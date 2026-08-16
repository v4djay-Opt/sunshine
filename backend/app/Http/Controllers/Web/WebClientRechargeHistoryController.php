<?php

namespace App\Http\Controllers\Web;

use App\Domain\Dashboard\DashboardDateRange;
use App\Models\Payment;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebClientRechargeHistoryController
{
    public function __invoke(Request $request): View
    {
        $client = $request->user()->project;
        abort_unless($client, 403);
        $values = $request->validate([
            'date_filter' => ['nullable', 'in:today,yesterday,last_7_days,this_month,custom'],
            'date_from' => ['required_if:date_filter,custom', 'nullable', 'date_format:Y-m-d'],
            'date_to' => ['required_if:date_filter,custom', 'nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);
        $range = $this->dateRange($values);

        $recharges = Payment::query()
            ->where('project_id', $client->id)
            ->whereNull('campaign_id')
            ->whereDate('payment_date', '>=', $range->from->toDateString())
            ->whereDate('payment_date', '<=', $range->to->toDateString())
            ->latest('payment_date')
            ->latest('id')
            ->get(['amount', 'payment_date', 'payment_mode', 'reference_number', 'status']);
        $total = $recharges
            ->where('status', 'active')
            ->reduce(fn (BigDecimal $sum, Payment $payment): BigDecimal => $sum->plus($payment->amount), BigDecimal::zero());
        $total = (string) $total->toScale(2);

        return view('client.recharges', compact('client', 'recharges', 'range', 'total'));
    }

    /** @param array<string, mixed> $values */
    private function dateRange(array $values): DashboardDateRange
    {
        $filter = $values['date_filter'] ?? 'this_month';
        $today = CarbonImmutable::today();

        return match ($filter) {
            'today' => new DashboardDateRange($filter, $today, $today),
            'yesterday' => new DashboardDateRange($filter, $today->subDay(), $today->subDay()),
            'last_7_days' => new DashboardDateRange($filter, $today->subDays(6), $today),
            'custom' => new DashboardDateRange(
                $filter,
                CarbonImmutable::createFromFormat('!Y-m-d', $values['date_from']),
                CarbonImmutable::createFromFormat('!Y-m-d', $values['date_to']),
            ),
            default => new DashboardDateRange('this_month', $today->startOfMonth(), $today),
        };
    }
}
