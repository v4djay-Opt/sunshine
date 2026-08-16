<?php

namespace App\Services;

use App\Domain\Billing\BillingCalculationInput;
use App\Domain\Billing\BillingCalculationResult;
use App\Domain\Billing\BillingCalculator;
use App\Models\Campaign;
use App\Models\Payment;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class CampaignCalculationService
{
    /**
     * @var array<string, string>
     */
    private const DEFAULT_BILLING_VALUES = [
        'fixed_billing_cpl' => '0.00',
        'gst_percentage' => '18.00',
        'custom_amount_per_lead' => '0.00',
        'previous_balance' => '0.00',
        'additional_charges' => '0.00',
        'discount' => '0.00',
    ];

    public function __construct(private readonly BillingCalculator $calculator) {}

    /**
     * @param  array<string, int|float|string>  $billingOverrides
     */
    public function calculate(
        Campaign $campaign,
        CarbonImmutable $dateFrom,
        CarbonImmutable $dateTo,
        array $billingOverrides = [],
    ): BillingCalculationResult {
        $metrics = $campaign->dailyMetrics()
            ->whereDate('metric_date', '>=', $dateFrom->toDateString())
            ->whereDate('metric_date', '<=', $dateTo->toDateString())
            ->get(['spend', 'leads']);

        $totalSpend = $this->sumDecimals($metrics->pluck('spend'));
        $totalLeads = $metrics->sum(fn ($metric): int => $metric->leads);
        $amountReceived = $this->sumDecimals($this->activePaymentAmounts(
            $campaign,
            $dateFrom,
            $dateTo,
        ));

        $billingValues = array_replace(
            self::DEFAULT_BILLING_VALUES,
            $this->currentBillingValues($campaign),
            $billingOverrides,
        );

        return $this->calculator->calculate(new BillingCalculationInput(
            amountSpent: $totalSpend,
            totalLeads: $totalLeads,
            fixedBillingCpl: (string) $billingValues['fixed_billing_cpl'],
            gstPercentage: (string) $billingValues['gst_percentage'],
            customAmountPerLead: (string) $billingValues['custom_amount_per_lead'],
            previousBalance: (string) $billingValues['previous_balance'],
            additionalCharges: (string) $billingValues['additional_charges'],
            discount: (string) $billingValues['discount'],
            amountReceived: $amountReceived,
        ));
    }

    /**
     * @return array<string, string>
     */
    private function currentBillingValues(Campaign $campaign): array
    {
        $settings = $campaign->latestBillingSetting()->first();

        if (! $settings) {
            return [];
        }

        return [
            'gst_percentage' => $settings->gst_percentage,
            'custom_amount_per_lead' => $settings->custom_amount_per_lead,
        ];
    }

    private function activePaymentAmounts(
        Campaign $campaign,
        CarbonImmutable $dateFrom,
        CarbonImmutable $dateTo,
    ): iterable {
        return Payment::query()
            ->where('status', 'active')
            ->whereDate('payment_date', '>=', $dateFrom->toDateString())
            ->whereDate('payment_date', '<=', $dateTo->toDateString())
            ->where(function (Builder $query) use ($campaign): void {
                $query
                    ->where(function (Builder $projectPayments) use ($campaign): void {
                        $projectPayments
                            ->where('project_id', $campaign->project_id)
                            ->whereNull('campaign_id');
                    })
                    ->orWhere('campaign_id', $campaign->id);
            })
            ->pluck('amount');
    }

    private function sumDecimals(iterable $values): string
    {
        $total = BigDecimal::zero();

        foreach ($values as $value) {
            $total = $total->plus((string) $value);
        }

        return (string) $total;
    }
}
