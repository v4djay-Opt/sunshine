<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\CampaignIndexRequest;
use App\Models\Campaign;
use App\Services\Dashboard\CampaignFilterService;
use App\Services\Dashboard\ClientPortalPresenter;
use App\Services\Dashboard\CampaignReadService;
use App\Services\Dashboard\DashboardDateRangeResolver;
use Illuminate\Http\JsonResponse;

class CampaignIndexController extends Controller
{
    public function __invoke(
        CampaignIndexRequest $request,
        CampaignFilterService $filters,
        DashboardDateRangeResolver $dateRanges,
        CampaignReadService $campaignReads,
        ClientPortalPresenter $clientPortal,
    ): JsonResponse {
        $validated = $request->validated();
        $campaignQuery = $filters->query($validated, $request->user());
        $range = $dateRanges->resolve($validated, clone $campaignQuery);
        $paginator = $campaignQuery
            ->with(['project:id,name', 'metaAdAccount:id,name,meta_ad_account_id'])
            ->orderBy('name')
            ->paginate((int) ($validated['per_page'] ?? 20));
        $rows = $paginator->getCollection()
            ->map(fn (Campaign $campaign): array => $campaignReads->row($campaign, $range))
            ->map(fn (array $row): array => $request->user()->role->value === 'client'
                ? $clientPortal->campaign($row)
                : $row)
            ->values();

        return $this->success(array_merge($range->toArray(), [
            'campaigns' => $rows,
        ]), meta: [
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }
}
