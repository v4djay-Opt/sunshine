<?php

namespace App\Services\Dashboard;

use App\Domain\Dashboard\DashboardDateRange;
use App\Models\Campaign;
use App\Models\Payment;
use App\Services\CampaignCalculationService;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\Builder;

class DashboardSummaryService
{
    public function __construct(
        private readonly CampaignCalculationService $calculationService,
    ) {}

    /**
     * @param  Builder<Campaign>  $campaignQuery
     * @return array<string, int|string>
     */
    public function summarize(Builder $campaignQuery, DashboardDateRange $range): array
    {
        $campaigns = $campaignQuery->get();
        $totals = [
            'spend' => BigDecimal::zero(),
            'leads' => 0,
            'base_billing' => BigDecimal::zero(),
            'gst_amount' => BigDecimal::zero(),
            'previous_balance' => BigDecimal::zero(),
            'additional_charges' => BigDecimal::zero(),
            'discount' => BigDecimal::zero(),
            'total_payable' => BigDecimal::zero(),
        ];

        foreach ($campaigns as $campaign) {
            $calculation = $this->calculationService->calculate(
                $campaign,
                $range->from,
                $range->to,
            );
            $totals['spend'] = $totals['spend']->plus($calculation->totalSpend);
            $totals['leads'] += $calculation->totalLeads;

            foreach ([
                'base_billing' => 'baseBilling',
                'gst_amount' => 'gstAmount',
                'previous_balance' => 'previousBalance',
                'additional_charges' => 'additionalCharges',
                'discount' => 'discount',
                'total_payable' => 'totalPayable',
            ] as $totalKey => $resultProperty) {
                $totals[$totalKey] = $totals[$totalKey]->plus($calculation->{$resultProperty});
            }
        }

        $amountReceived = $this->amountReceived($campaigns, $range);
        $actualCpl = $totals['leads'] === 0
            ? BigDecimal::zero()
            : $totals['spend']->dividedBy($totals['leads'], 4, RoundingMode::HalfUp);

        return [
            'spend' => $this->money($totals['spend']),
            'leads' => $totals['leads'],
            'actual_cpl' => $this->rate($actualCpl),
            'base_billing' => $this->money($totals['base_billing']),
            'gst_amount' => $this->money($totals['gst_amount']),
            'previous_balance' => $this->money($totals['previous_balance']),
            'additional_charges' => $this->money($totals['additional_charges']),
            'discount' => $this->money($totals['discount']),
            'total_payable' => $this->money($totals['total_payable']),
            'amount_received' => $this->money($amountReceived),
            'balance' => $this->money($totals['total_payable']->minus($amountReceived)),
        ];
    }

    private function amountReceived(iterable $campaigns, DashboardDateRange $range): BigDecimal
    {
        $campaignIds = collect($campaigns)->pluck('id')->all();
        $projectIds = collect($campaigns)->pluck('project_id')->unique()->values()->all();

        if ($campaignIds === []) {
            return BigDecimal::zero();
        }

        $amounts = Payment::query()
            ->where('status', 'active')
            ->whereDate('payment_date', '>=', $range->from->toDateString())
            ->whereDate('payment_date', '<=', $range->to->toDateString())
            ->where(function (Builder $query) use ($campaignIds, $projectIds): void {
                $query
                    ->whereIn('campaign_id', $campaignIds)
                    ->orWhere(function (Builder $projectPayments) use ($projectIds): void {
                        $projectPayments
                            ->whereNull('campaign_id')
                            ->whereIn('project_id', $projectIds);
                    });
            })
            ->pluck('amount');
        $total = BigDecimal::zero();

        foreach ($amounts as $amount) {
            $total = $total->plus((string) $amount);
        }

        return $total;
    }

    private function money(BigDecimal $value): string
    {
        return (string) $value->toScale(2, RoundingMode::HalfUp);
    }

    private function rate(BigDecimal $value): string
    {
        return (string) $value->toScale(4, RoundingMode::HalfUp);
    }
}
