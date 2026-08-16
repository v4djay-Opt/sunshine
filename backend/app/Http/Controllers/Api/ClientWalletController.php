<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\ClientWalletRequest;
use App\Models\Payment;
use App\Models\CampaignDailyMetric;
use App\Models\Campaign;
use App\Services\CampaignCalculationService;
use App\Services\Dashboard\DashboardDateRangeResolver;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

class ClientWalletController extends Controller
{
    public function __invoke(
        ClientWalletRequest $request,
        CampaignCalculationService $calculator,
        DashboardDateRangeResolver $dateRanges,
    ): JsonResponse
    {
        $client = $request->user()->project;
        abort_unless($client, 403);

        $recharged = BigDecimal::zero();
        foreach (Payment::query()->where('project_id', $client->id)->whereNull('campaign_id')->where('status', 'active')->pluck('amount') as $amount) {
            $recharged = $recharged->plus((string) $amount);
        }
        $lastRecharge = Payment::query()
            ->where('project_id', $client->id)
            ->whereNull('campaign_id')
            ->where('status', 'active')
            ->latest('payment_date')
            ->latest('id')
            ->first(['amount', 'payment_date']);

        $deducted = BigDecimal::zero();
        $from = CarbonImmutable::now()->startOfDay()->subYears(10);
        $to = CarbonImmutable::now()->endOfDay();
        foreach ($client->campaigns as $campaign) {
            $deducted = $deducted->plus($calculator->calculate($campaign, $from, $to)->totalPayable);
        }
        $campaigns = $client->campaigns()->get();
        $range = $dateRanges->resolve(
            $request->validated(),
            Campaign::query()->where('project_id', $client->id),
        );
        $dailyDeductions = CampaignDailyMetric::query()
            ->whereIn('campaign_id', $campaigns->pluck('id'))
            ->whereDate('metric_date', '>=', $range->from->toDateString())
            ->whereDate('metric_date', '<=', $range->to->toDateString())
            ->select('metric_date')
            ->distinct()
            ->latest('metric_date')
            ->limit(90)
            ->pluck('metric_date')
            ->map(function ($date) use ($campaigns, $calculator): array {
                $day = CarbonImmutable::parse($date);
                $amount = BigDecimal::zero();
                foreach ($campaigns as $campaign) {
                    $amount = $amount->plus($calculator->calculate($campaign, $day, $day)->totalPayable);
                }

                return ['date' => $day->toDateString(), 'amount' => $this->money($amount)];
            })->all();
        $rechargeHistory = Payment::query()
            ->where('project_id', $client->id)
            ->whereNull('campaign_id')
            ->whereDate('payment_date', '>=', $range->from->toDateString())
            ->whereDate('payment_date', '<=', $range->to->toDateString())
            ->latest('payment_date')
            ->latest('id')
            ->limit(90)
            ->get(['amount', 'payment_date', 'status'])
            ->map(fn (Payment $payment): array => [
                'date' => $payment->payment_date->toDateString(),
                'amount' => $payment->amount,
                'status' => $payment->status,
            ])->all();

        return $this->success([
            'total_recharged' => $this->money($recharged),
            'total_deducted' => $this->money($deducted),
            'available_balance' => $this->money($recharged->minus($deducted)),
            'last_recharge' => $lastRecharge ? [
                'amount' => $lastRecharge->amount,
                'date' => $lastRecharge->payment_date->toDateString(),
            ] : null,
            'daily_deductions' => $dailyDeductions,
            'recharge_history' => $rechargeHistory,
            'date_filter' => $range->filter,
            'date_from' => $range->from->toDateString(),
            'date_to' => $range->to->toDateString(),
        ]);
    }

    private function money(BigDecimal $value): string
    {
        return (string) $value->toScale(2, RoundingMode::HalfUp);
    }
}
