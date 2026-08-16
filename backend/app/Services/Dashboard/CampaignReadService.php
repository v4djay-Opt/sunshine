<?php

namespace App\Services\Dashboard;

use App\Domain\Billing\BillingCalculationResult;
use App\Domain\Dashboard\DashboardDateRange;
use App\Models\CalculationSnapshot;
use App\Models\Campaign;
use App\Models\CampaignBillingSetting;
use App\Models\MetaSyncRun;
use App\Models\Payment;
use App\Services\CampaignCalculationService;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\Builder;

class CampaignReadService
{
    public function __construct(
        private readonly CampaignCalculationService $calculationService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function row(Campaign $campaign, DashboardDateRange $range): array
    {
        $calculation = $this->calculationService->calculate(
            $campaign,
            $range->from,
            $range->to,
        );

        return $this->rowData($campaign, $range, $calculation);
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(Campaign $campaign, DashboardDateRange $range): array
    {
        $calculation = $this->calculationService->calculate(
            $campaign,
            $range->from,
            $range->to,
        );
        $row = $this->rowData($campaign, $range, $calculation);
        $settings = $campaign->latestBillingSetting()->first();
        $latestSnapshot = $campaign->calculationSnapshots()->latest('created_at')->first();
        $latestSync = $campaign->metaAdAccount->syncRuns()->latest()->first();

        return array_merge($row, $range->toArray(), [
            'started_at' => $campaign->started_at?->toISOString(),
            'stopped_at' => $campaign->stopped_at?->toISOString(),
            'billing_settings' => $this->billingSettings($settings, $calculation->toArray()),
            'calculation' => $calculation->toArray(),
            'payments' => $this->payments($campaign, $range),
            'latest_calculation_snapshot' => $this->snapshot($latestSnapshot),
            'last_meta_sync' => $this->syncRun($latestSync),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function rowData(
        Campaign $campaign,
        DashboardDateRange $range,
        BillingCalculationResult $calculation,
    ): array {
        $campaign->loadMissing([
            'project:id,name',
            'metaAdAccount:id,name,meta_ad_account_id',
        ]);

        return [
            'id' => $campaign->id,
            'name' => $campaign->name,
            'status' => $campaign->status,
            'objective' => $campaign->objective,
            'project' => [
                'id' => $campaign->project->id,
                'name' => $campaign->project->name,
            ],
            'meta_ad_account' => [
                'id' => $campaign->metaAdAccount->id,
                'name' => $campaign->metaAdAccount->name,
                'external_id' => $campaign->metaAdAccount->meta_ad_account_id,
            ],
            'metrics' => array_merge([
                'spend' => $calculation->totalSpend,
                'leads' => $calculation->totalLeads,
                'actual_cpl' => $calculation->actualCpl,
            ], $this->performanceMetrics($campaign, $range, $calculation->totalSpend)),
            'billing' => [
                'fixed_billing_cpl' => $calculation->fixedBillingCpl,
                'base_billing' => $calculation->baseBilling,
                'gst_amount' => $calculation->gstAmount,
                'total_payable' => $calculation->totalPayable,
                'amount_received' => $calculation->amountReceived,
                'balance' => $calculation->balance,
            ],
            'last_synced_at' => $campaign->last_synced_at?->toISOString(),
        ];
    }

    /**
     * @return array{impressions: int, reach: int, clicks: int, cpc: string, cpm: string, ctr: string}
     */
    private function performanceMetrics(
        Campaign $campaign,
        DashboardDateRange $range,
        string $spend,
    ): array {
        $metrics = $campaign->dailyMetrics()
            ->whereDate('metric_date', '>=', $range->from->toDateString())
            ->whereDate('metric_date', '<=', $range->to->toDateString())
            ->selectRaw('COALESCE(SUM(impressions), 0) as impressions')
            ->selectRaw('COALESCE(SUM(reach), 0) as reach')
            ->selectRaw('COALESCE(SUM(clicks), 0) as clicks')
            ->firstOrFail();

        $impressions = (int) $metrics->impressions;
        $reach = (int) $metrics->reach;
        $clicks = (int) $metrics->clicks;

        return [
            'impressions' => $impressions,
            'reach' => $reach,
            'clicks' => $clicks,
            'cpc' => $this->divide($spend, $clicks),
            'cpm' => $this->divide(BigDecimal::of($spend)->multipliedBy(1000), $impressions),
            'ctr' => $this->divide(BigDecimal::of($clicks)->multipliedBy(100), $impressions),
        ];
    }

    private function divide(BigDecimal|string $numerator, int $denominator): string
    {
        if ($denominator === 0) {
            return '0.0000';
        }

        return (string) BigDecimal::of($numerator)
            ->dividedBy($denominator, 4, RoundingMode::HalfUp);
    }

    /**
     * @param  array<string, int|string>  $calculation
     * @return array<string, mixed>
     */
    private function billingSettings(
        ?CampaignBillingSetting $settings,
        array $calculation,
    ): array {
        return [
            'id' => $settings?->id,
            'fixed_billing_cpl' => $calculation['fixed_billing_cpl'],
            'gst_percentage' => $calculation['gst_percentage'],
            'custom_amount_per_lead' => $calculation['custom_amount_per_lead'],
            'previous_balance' => $calculation['previous_balance'],
            'additional_charges' => $calculation['additional_charges'],
            'discount' => $calculation['discount'],
            'internal_notes' => $settings?->internal_notes,
            'effective_from' => $settings?->effective_from?->toDateString(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function payments(Campaign $campaign, DashboardDateRange $range): array
    {
        return Payment::query()
            ->whereDate('payment_date', '>=', $range->from->toDateString())
            ->whereDate('payment_date', '<=', $range->to->toDateString())
            ->where(function (Builder $query) use ($campaign): void {
                $query
                    ->where(function (Builder $projectPayments) use ($campaign): void {
                        $projectPayments
                            ->where('project_id', $campaign->project_id)
                            ->whereNull('campaign_id');
                    })
                    ->orWhere('campaign_id', $campaign->id);
            })
            ->latest('payment_date')
            ->latest('id')
            ->get()
            ->map(static fn (Payment $payment): array => [
                'id' => $payment->id,
                'scope' => $payment->campaign_id ? 'campaign' : 'project',
                'amount' => $payment->amount,
                'payment_date' => $payment->payment_date->toDateString(),
                'payment_mode' => $payment->payment_mode,
                'reference_number' => $payment->reference_number,
                'notes' => $payment->notes,
                'status' => $payment->status,
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function snapshot(?CalculationSnapshot $snapshot): ?array
    {
        if (! $snapshot) {
            return null;
        }

        return [
            'id' => $snapshot->id,
            'date_from' => $snapshot->date_from?->toDateString(),
            'date_to' => $snapshot->date_to?->toDateString(),
            'calculation' => [
                'total_spend' => $snapshot->total_spend,
                'total_leads' => $snapshot->total_leads,
                'actual_cpl' => $snapshot->actual_cpl,
                'base_billing' => $snapshot->base_billing,
                'gst_amount' => $snapshot->gst_amount,
                'total_payable' => $snapshot->total_payable,
                'amount_received' => $snapshot->amount_received,
                'balance' => $snapshot->balance,
            ],
            'source' => $snapshot->source,
            'created_at' => $snapshot->created_at?->toISOString(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function syncRun(?MetaSyncRun $run): ?array
    {
        if (! $run) {
            return null;
        }

        return [
            'id' => $run->id,
            'status' => $run->status,
            'sync_type' => $run->sync_type,
            'date_from' => $run->date_from?->toDateString(),
            'date_to' => $run->date_to?->toDateString(),
            'campaigns_synced' => $run->campaigns_synced,
            'metrics_synced' => $run->metrics_synced,
            'finished_at' => $run->finished_at?->toISOString(),
            'error_message' => $run->error_message,
        ];
    }
}
