<?php

namespace App\Jobs;

use App\Models\MetaSyncRun;
use App\Services\Meta\MetaSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncMetaAdAccountJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [60, 300];

    public function __construct(public readonly int $syncRunId) {}

    public function handle(MetaSyncService $service): void
    {
        $service->execute(MetaSyncRun::query()->findOrFail($this->syncRunId));
    }
}
