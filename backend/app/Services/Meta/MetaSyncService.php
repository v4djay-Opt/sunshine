<?php

namespace App\Services\Meta;

use App\Contracts\MetaMarketingClient;
use App\Exceptions\MetaApiException;
use App\Jobs\SyncMetaAdAccountJob;
use App\Models\Campaign;
use App\Models\CampaignDailyMetric;
use App\Models\MetaAdAccount;
use App\Models\MetaSyncRun;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use UnexpectedValueException;

class MetaSyncService
{
    public function __construct(private readonly MetaMarketingClient $client) {}

    public function queue(
        MetaAdAccount $adAccount,
        CarbonImmutable $dateFrom,
        CarbonImmutable $dateTo,
        string $syncType,
        ?User $requestedBy = null,
    ): MetaSyncRun {
        if (! in_array($syncType, ['manual', 'scheduled'], true)) {
            throw new UnexpectedValueException('Unsupported Meta sync type.');
        }

        $run = MetaSyncRun::query()->create([
            'meta_ad_account_id' => $adAccount->id,
            'requested_by' => $requestedBy?->id,
            'sync_type' => $syncType,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'status' => 'pending',
        ]);

        SyncMetaAdAccountJob::dispatch($run->id)->afterCommit();

        return $run;
    }

    public function execute(MetaSyncRun $run): MetaSyncRun
    {
        $run->refresh()->load('metaAdAccount');
        $adAccount = $run->metaAdAccount;

        if (! $adAccount) {
            return $this->fail($run, new RuntimeException('The Meta ad account no longer exists.'));
        }

        $run->forceFill([
            'status' => 'running',
            'started_at' => now(),
            'finished_at' => null,
            'campaigns_synced' => 0,
            'metrics_synced' => 0,
            'error_message' => null,
            'raw_error' => null,
        ])->save();

        try {
            $dateFrom = CarbonImmutable::parse($run->date_from)->startOfDay();
            $dateTo = CarbonImmutable::parse($run->date_to)->startOfDay();
            $campaigns = [];
            $metricsSynced = 0;

            foreach ($this->client->campaigns($adAccount) as $payload) {
                $campaign = $this->upsertCampaign($adAccount, $payload);
                $campaigns[$campaign->meta_campaign_id] = $campaign;
            }

            foreach ($this->client->dailyInsights($adAccount, $dateFrom, $dateTo) as $payload) {
                $campaignId = $this->requiredString($payload, 'campaign_id');
                $campaign = $campaigns[$campaignId]
                    ?? $this->findOrCreateInsightCampaign($adAccount, $payload);
                $campaigns[$campaignId] = $campaign;

                $this->upsertMetric($campaign, $payload);
                $metricsSynced++;
            }

            $finishedAt = now();

            if ($campaigns !== []) {
                Campaign::query()
                    ->whereKey(array_map(
                        static fn (Campaign $campaign): int => $campaign->id,
                        array_values($campaigns),
                    ))
                    ->update(['last_synced_at' => $finishedAt]);
            }

            $adAccount->forceFill(['last_synced_at' => $finishedAt])->save();
            $run->forceFill([
                'status' => 'success',
                'finished_at' => $finishedAt,
                'campaigns_synced' => count($campaigns),
                'metrics_synced' => $metricsSynced,
            ])->save();

            return $run->refresh();
        } catch (Throwable $exception) {
            $this->fail($run, $exception);

            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function upsertCampaign(MetaAdAccount $adAccount, array $payload): Campaign
    {
        $externalId = $this->requiredString($payload, 'id');
        $campaign = Campaign::query()->where('meta_campaign_id', $externalId)->first();

        if ($campaign && $campaign->meta_ad_account_id !== $adAccount->id) {
            throw new UnexpectedValueException('Meta campaign ownership does not match the requested ad account.');
        }

        $campaign ??= new Campaign(['meta_campaign_id' => $externalId]);
        $campaign->fill([
            'project_id' => $adAccount->project_id,
            'meta_ad_account_id' => $adAccount->id,
            'name' => $this->requiredString($payload, 'name'),
            'status' => $this->optionalString($payload, 'effective_status')
                ?? $this->optionalString($payload, 'status')
                ?? 'UNKNOWN',
            'objective' => $this->optionalString($payload, 'objective'),
            'started_at' => $this->optionalDateTime($payload, 'start_time'),
            'stopped_at' => $this->optionalDateTime($payload, 'stop_time'),
        ])->save();

        return $campaign;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function findOrCreateInsightCampaign(MetaAdAccount $adAccount, array $payload): Campaign
    {
        $externalId = $this->requiredString($payload, 'campaign_id');
        $campaign = Campaign::query()->where('meta_campaign_id', $externalId)->first();

        if ($campaign && $campaign->meta_ad_account_id !== $adAccount->id) {
            throw new UnexpectedValueException('Meta insight ownership does not match the requested ad account.');
        }

        if ($campaign) {
            return $campaign;
        }

        return Campaign::query()->create([
            'project_id' => $adAccount->project_id,
            'meta_ad_account_id' => $adAccount->id,
            'meta_campaign_id' => $externalId,
            'name' => $this->optionalString($payload, 'campaign_name') ?? $externalId,
            'status' => 'UNKNOWN',
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function upsertMetric(Campaign $campaign, array $payload): CampaignDailyMetric
    {
        $metricDate = CarbonImmutable::createFromFormat(
            'Y-m-d',
            $this->requiredString($payload, 'date_start'),
        )->startOfDay();
        $metric = CampaignDailyMetric::query()
            ->where('campaign_id', $campaign->id)
            ->whereDate('metric_date', $metricDate->toDateString())
            ->first() ?? new CampaignDailyMetric;

        $metric->fill([
            'campaign_id' => $campaign->id,
            'metric_date' => $metricDate,
            'spend' => $this->numericString($payload['spend'] ?? 0),
            'leads' => $this->leadCount($payload['actions'] ?? []),
            'impressions' => $this->integerValue($payload['impressions'] ?? 0),
            'reach' => $this->integerValue($payload['reach'] ?? 0),
            'clicks' => $this->integerValue($payload['clicks'] ?? 0),
            'cpc' => $this->nullableNumericString($payload['cpc'] ?? null),
            'cpm' => $this->nullableNumericString($payload['cpm'] ?? null),
            'ctr' => $this->nullableNumericString($payload['ctr'] ?? null),
            'raw_meta_payload' => $payload,
        ])->save();

        return $metric;
    }

    private function fail(MetaSyncRun $run, Throwable $exception): MetaSyncRun
    {
        $context = $exception instanceof MetaApiException
            ? array_merge(['http_status' => $exception->httpStatus], $exception->context)
            : [
                'exception' => $exception::class,
                'code' => $exception->getCode(),
            ];

        $run->forceFill([
            'status' => 'failed',
            'finished_at' => now(),
            'error_message' => Str::limit($exception->getMessage(), 2000, ''),
            'raw_error' => $context,
        ])->save();

        Log::error('Meta synchronization failed.', [
            'sync_run_id' => $run->id,
            'meta_ad_account_id' => $run->meta_ad_account_id,
            'error' => $context,
        ]);

        return $run->refresh();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function requiredString(array $payload, string $key): string
    {
        $value = $this->optionalString($payload, $key);

        if ($value === null) {
            throw new UnexpectedValueException("Meta response is missing {$key}.");
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function optionalString(array $payload, string $key): ?string
    {
        $value = $payload[$key] ?? null;

        if (! is_scalar($value) || trim((string) $value) === '') {
            return null;
        }

        return trim((string) $value);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function optionalDateTime(array $payload, string $key): ?CarbonImmutable
    {
        $value = $this->optionalString($payload, $key);

        return $value ? CarbonImmutable::parse($value) : null;
    }

    private function numericString(mixed $value): string
    {
        if (! is_numeric($value)) {
            throw new UnexpectedValueException('Meta returned a non-numeric metric.');
        }

        return (string) $value;
    }

    private function nullableNumericString(mixed $value): ?string
    {
        return $value === null || $value === '' ? null : $this->numericString($value);
    }

    private function integerValue(mixed $value): int
    {
        if (! is_numeric($value) || (float) $value < 0) {
            throw new UnexpectedValueException('Meta returned an invalid count metric.');
        }

        return (int) round((float) $value);
    }

    private function leadCount(mixed $actions): int
    {
        if (! is_array($actions)) {
            return 0;
        }

        foreach (config('services.meta.lead_action_types', []) as $actionType) {
            foreach ($actions as $action) {
                if (is_array($action) && ($action['action_type'] ?? null) === $actionType) {
                    return $this->integerValue($action['value'] ?? 0);
                }
            }
        }

        return 0;
    }
}
