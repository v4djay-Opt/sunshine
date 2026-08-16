<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MetaAdAccount;
use App\Models\MetaSyncRun;
use Illuminate\Http\JsonResponse;

class SyncStatusController extends Controller
{
    public function index(): JsonResponse
    {
        $recentRuns = MetaSyncRun::query()
            ->with('metaAdAccount:id,name,meta_ad_account_id')
            ->latest()
            ->limit(25)
            ->get()
            ->map(fn (MetaSyncRun $run): array => $this->runData($run));

        $latestByAccount = MetaAdAccount::query()
            ->with('latestSyncRun')
            ->orderBy('name')
            ->get()
            ->map(fn (MetaAdAccount $account): array => [
                'meta_ad_account_id' => $account->id,
                'external_id' => $account->meta_ad_account_id,
                'name' => $account->name,
                'last_synced_at' => $account->last_synced_at?->toISOString(),
                'latest_run' => $account->latestSyncRun
                    ? $this->runData($account->latestSyncRun)
                    : null,
            ]);

        return $this->success([
            'recent_runs' => $recentRuns,
            'latest_by_account' => $latestByAccount,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function runData(MetaSyncRun $run): array
    {
        return [
            'id' => $run->id,
            'meta_ad_account_id' => $run->meta_ad_account_id,
            'account_name' => $run->metaAdAccount?->name,
            'sync_type' => $run->sync_type,
            'date_from' => $run->date_from?->toDateString(),
            'date_to' => $run->date_to?->toDateString(),
            'status' => $run->status,
            'started_at' => $run->started_at?->toISOString(),
            'finished_at' => $run->finished_at?->toISOString(),
            'campaigns_synced' => $run->campaigns_synced,
            'metrics_synced' => $run->metrics_synced,
            'error_message' => $run->error_message,
        ];
    }
}
