<?php

namespace App\Http\Controllers\Web;

use App\Models\Campaign;
use App\Services\Dashboard\CampaignReadService;
use App\Services\Dashboard\DashboardDateRangeResolver;
use Brick\Math\BigDecimal;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebClientPortalController
{
    public function __invoke(Request $request, DashboardDateRangeResolver $dateRanges, CampaignReadService $campaigns): View
    {
        $client = $request->user()->project;
        abort_unless($client, 403);
        $query = Campaign::query()->where('project_id', $client->id);
        $range = $dateRanges->resolve($request->all(), $query);
        $rows = (clone $query)->with(['project', 'metaAdAccount'])->orderBy('name')->get()->map(fn (Campaign $campaign): array => $campaigns->row($campaign, $range));
        $totalPayable = $rows->reduce(
            fn (BigDecimal $total, array $row): BigDecimal => $total->plus($row['billing']['total_payable']),
            BigDecimal::zero(),
        );
        $summary = [
            'campaigns' => $rows->count(),
            'active_campaigns' => $rows->filter(fn (array $row): bool => strtoupper($row['status']) === 'ACTIVE')->count(),
            'leads' => $rows->sum(fn (array $row): int => $row['metrics']['leads']),
            'payable' => (string) $totalPayable->toScale(2),
        ];
        return view('client.portal', compact('client', 'rows', 'range', 'summary'));
    }
}
