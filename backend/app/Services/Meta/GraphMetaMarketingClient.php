<?php

namespace App\Services\Meta;

use App\Contracts\MetaMarketingClient;
use App\Exceptions\MetaApiException;
use App\Models\MetaAdAccount;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

class GraphMetaMarketingClient implements MetaMarketingClient
{
    private const RETRIABLE_ERROR_CODES = [1, 2, 4, 17, 32, 613, 80004];

    public function campaigns(MetaAdAccount $adAccount): iterable
    {
        yield from $this->paginate($adAccount, $this->accountPath($adAccount, 'campaigns'), [
            'fields' => 'id,name,status,effective_status,objective,start_time,stop_time',
            'limit' => config('services.meta.page_size'),
        ]);
    }

    public function dailyInsights(
        MetaAdAccount $adAccount,
        CarbonImmutable $dateFrom,
        CarbonImmutable $dateTo,
    ): iterable {
        yield from $this->paginate($adAccount, $this->accountPath($adAccount, 'insights'), [
            'level' => 'campaign',
            'fields' => 'campaign_id,campaign_name,spend,impressions,reach,clicks,cpc,cpm,ctr,actions,date_start,date_stop',
            'time_increment' => 1,
            'time_range' => json_encode([
                'since' => $dateFrom->toDateString(),
                'until' => $dateTo->toDateString(),
            ], JSON_THROW_ON_ERROR),
            'limit' => config('services.meta.page_size'),
        ]);
    }

    /**
     * @param  array<string, mixed>  $parameters
     * @return iterable<int, array<string, mixed>>
     */
    private function paginate(MetaAdAccount $adAccount, string $path, array $parameters): iterable
    {
        $after = null;
        $pages = 0;
        $maximumPages = max(1, (int) config('services.meta.maximum_pages', 1000));

        do {
            $pageParameters = $parameters;

            if ($after !== null) {
                $pageParameters['after'] = $after;
            }

            $payload = $this->get($adAccount, $path, $pageParameters);
            $data = $payload['data'] ?? null;

            if (! is_array($data)) {
                throw new UnexpectedValueException('Meta returned an invalid paginated response.');
            }

            foreach ($data as $row) {
                if (! is_array($row)) {
                    throw new UnexpectedValueException('Meta returned an invalid data row.');
                }

                yield $row;
            }

            $after = data_get($payload, 'paging.next')
                ? data_get($payload, 'paging.cursors.after')
                : null;
            $pages++;

            if ($after !== null && $pages >= $maximumPages) {
                throw new UnexpectedValueException('Meta pagination exceeded the configured page limit.');
            }
        } while (is_string($after) && $after !== '');
    }

    /**
     * @param  array<string, mixed>  $parameters
     * @return array<string, mixed>
     */
    private function get(MetaAdAccount $adAccount, string $path, array $parameters): array
    {
        $token = trim((string) ($adAccount->metaConnectionSetting?->access_token ?: config('services.meta.access_token')));

        if ($token === '') {
            throw new MetaApiException('Meta access token is not configured.', 0, [
                'reason' => 'missing_access_token',
            ]);
        }

        $maximumAttempts = max(1, (int) config('services.meta.maximum_attempts', 4));

        for ($attempt = 1; $attempt <= $maximumAttempts; $attempt++) {
            $response = Http::acceptJson()
                ->withToken($token)
                ->timeout((int) config('services.meta.timeout_seconds', 30))
                ->get($this->url($path), $parameters);

            if ($response->successful()) {
                $payload = $response->json();

                if (! is_array($payload)) {
                    throw new UnexpectedValueException('Meta returned a non-JSON response.');
                }

                return $payload;
            }

            if ($attempt < $maximumAttempts && $this->isRetriable($response)) {
                $this->pauseBeforeRetry($response, $attempt);

                continue;
            }

            throw $this->exceptionFrom($response);
        }

        throw new MetaApiException('Meta request failed after retries.', 0);
    }

    private function accountPath(MetaAdAccount $adAccount, string $edge): string
    {
        $accountId = $adAccount->meta_ad_account_id;

        if (! str_starts_with($accountId, 'act_')) {
            $accountId = "act_{$accountId}";
        }

        return "{$accountId}/{$edge}";
    }

    private function url(string $path): string
    {
        $baseUrl = rtrim((string) config('services.meta.base_url'), '/');
        $version = trim((string) config('services.meta.graph_version'), '/');

        return "{$baseUrl}/{$version}/".ltrim($path, '/');
    }

    private function isRetriable(Response $response): bool
    {
        $errorCode = (int) data_get($response->json(), 'error.code', 0);

        return $response->status() === 429
            || $response->serverError()
            || data_get($response->json(), 'error.is_transient') === true
            || in_array($errorCode, self::RETRIABLE_ERROR_CODES, true);
    }

    private function pauseBeforeRetry(Response $response, int $attempt): void
    {
        $retryAfterSeconds = max(0, (int) $response->header('Retry-After'));
        $baseMilliseconds = max(0, (int) config('services.meta.retry_base_milliseconds', 500));
        $delayMicroseconds = $retryAfterSeconds > 0
            ? $retryAfterSeconds * 1_000_000
            : $baseMilliseconds * (2 ** ($attempt - 1)) * 1000;

        if ($delayMicroseconds > 0) {
            usleep($delayMicroseconds);
        }
    }

    private function exceptionFrom(Response $response): MetaApiException
    {
        $error = $response->json('error');
        $error = is_array($error) ? $error : [];
        $message = is_string($error['message'] ?? null)
            ? $error['message']
            : 'Meta API request failed.';

        return new MetaApiException($message, $response->status(), array_filter([
            'type' => $error['type'] ?? null,
            'code' => $error['code'] ?? null,
            'error_subcode' => $error['error_subcode'] ?? null,
            'is_transient' => $error['is_transient'] ?? null,
            'fbtrace_id' => $error['fbtrace_id'] ?? null,
        ], static fn (mixed $value): bool => $value !== null));
    }
}
