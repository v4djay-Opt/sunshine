<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\CampaignDetailRequest;
use App\Models\Campaign;
use App\Services\Dashboard\CampaignFilterService;
use App\Services\Dashboard\ClientPortalPresenter;
use App\Services\Dashboard\CampaignReadService;
use App\Services\Dashboard\DashboardDateRangeResolver;
use Illuminate\Http\JsonResponse;

class CampaignShowController extends Controller
{
    public function __invoke(
        CampaignDetailRequest $request,
        Campaign $campaign,
        CampaignFilterService $filters,
        DashboardDateRangeResolver $dateRanges,
        CampaignReadService $campaignReads,
        ClientPortalPresenter $clientPortal,
    ): JsonResponse {
        $campaignQuery = $filters->query([], $request->user())->whereKey($campaign->id);
        abort_unless($campaignQuery->exists(), 404);
        $range = $dateRanges->resolve($request->validated(), $campaignQuery);

        $detail = $campaignReads->detail($campaign, $range);

        return $this->success($request->user()->role->value === 'client'
            ? $clientPortal->detail($detail)
            : $detail);
    }
}
