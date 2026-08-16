<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\DashboardSummaryRequest;
use App\Services\Dashboard\CampaignFilterService;
use App\Services\Dashboard\ClientPortalPresenter;
use App\Services\Dashboard\DashboardDateRangeResolver;
use App\Services\Dashboard\DashboardSummaryService;
use Illuminate\Http\JsonResponse;

class DashboardSummaryController extends Controller
{
    public function __invoke(
        DashboardSummaryRequest $request,
        CampaignFilterService $filters,
        DashboardDateRangeResolver $dateRanges,
        DashboardSummaryService $summaries,
        ClientPortalPresenter $clientPortal,
    ): JsonResponse {
        $validated = $request->validated();
        $campaignQuery = $filters->query($validated, $request->user());
        $range = $dateRanges->resolve($validated, clone $campaignQuery);

        $totals = $summaries->summarize($campaignQuery, $range);

        return $this->success(array_merge($range->toArray(), [
            'totals' => $request->user()->role->value === 'client'
                ? $clientPortal->summary($totals)
                : $totals,
        ]));
    }
}
