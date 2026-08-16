<?php

namespace App\Http\Controllers\Web;

use App\Models\Campaign;
use App\Models\Payment;
use App\Models\Project;
use App\Services\CampaignCalculationService;
use App\Services\Dashboard\DashboardDateRangeResolver;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebClientDashboardController
{
    public function __invoke(Request $request, DashboardDateRangeResolver $dateRanges, CampaignCalculationService $calculator): View
    {
        $filters = $request->validate(['date_filter' => ['nullable', 'in:today,yesterday,last_7_days,this_month,custom'], 'date_from' => ['nullable', 'date_format:Y-m-d', 'required_if:date_filter,custom', 'before_or_equal:date_to'], 'date_to' => ['nullable', 'date_format:Y-m-d', 'required_if:date_filter,custom', 'after_or_equal:date_from']]);
        $range = $dateRanges->resolve($filters, Campaign::query());
        $clients = Project::query()->with('campaigns')->orderBy('name')->get()->map(fn (Project $client): array => $this->card($client, $range->from, $range->to, $calculator));

        return view('admin.client-dashboard', compact('clients', 'range'));
    }

    /** @return array<string, int|string|Project> */
    private function card(Project $client, CarbonImmutable $from, CarbonImmutable $to, CampaignCalculationService $calculator): array
    {
        $spend = BigDecimal::zero();
        $leads = 0;
        $payable = BigDecimal::zero();
        foreach ($client->campaigns as $campaign) {
            $result = $calculator->calculate($campaign, $from, $to);
            $spend = $spend->plus($result->totalSpend);
            $leads += $result->totalLeads;
            $payable = $payable->plus($result->totalPayable);
        }
        $recharged = BigDecimal::zero();
        foreach (Payment::query()->where('project_id', $client->id)->whereNull('campaign_id')->where('status', 'active')->whereBetween('payment_date', [$from->toDateString(), $to->toDateString()])->pluck('amount') as $amount) {
            $recharged = $recharged->plus((string) $amount);
        }

        return ['model' => $client, 'name' => $client->client_name ?: $client->name, 'campaigns' => $client->campaigns->count(), 'leads' => $leads, 'actual_cpl' => $this->rate($leads === 0 ? BigDecimal::zero() : $spend->dividedBy($leads, 4, RoundingMode::HalfUp)), 'payable' => $this->money($payable), 'recharged' => $this->money($recharged), 'balance' => $this->money($recharged->minus($payable))];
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
