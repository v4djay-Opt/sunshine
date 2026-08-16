<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Meta\ManualMetaSyncRequest;
use App\Models\MetaAdAccount;
use App\Services\Meta\MetaSyncService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

class MetaSyncController extends Controller
{
    public function store(ManualMetaSyncRequest $request, MetaSyncService $service): JsonResponse
    {
        $validated = $request->validated();
        $adAccount = MetaAdAccount::query()->findOrFail($validated['meta_ad_account_id']);
        $run = $service->queue(
            $adAccount,
            CarbonImmutable::createFromFormat('Y-m-d', $validated['date_from'])->startOfDay(),
            CarbonImmutable::createFromFormat('Y-m-d', $validated['date_to'])->startOfDay(),
            'manual',
            $request->user(),
        );

        return $this->success([
            'sync_run_id' => $run->id,
            'status' => $run->status,
        ], 'Sync queued', status: 202);
    }
}
