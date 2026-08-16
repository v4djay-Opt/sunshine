<?php

use App\Models\MetaAdAccount;
use App\Services\Meta\MetaSyncService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Symfony\Component\Console\Command\Command;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command(
    'meta:sync {--account= : Local Meta ad account ID} {--from= : Start date (Y-m-d)} {--to= : End date (Y-m-d)}',
    function (MetaSyncService $service): int {
        $lookbackDays = max(1, (int) config('services.meta.sync_lookback_days', 3));
        $dateTo = $this->option('to')
            ? CarbonImmutable::createFromFormat('Y-m-d', $this->option('to'))->startOfDay()
            : CarbonImmutable::today();
        $dateFrom = $this->option('from')
            ? CarbonImmutable::createFromFormat('Y-m-d', $this->option('from'))->startOfDay()
            : $dateTo->subDays($lookbackDays - 1);

        if ($dateFrom->greaterThan($dateTo)) {
            $this->error('The start date must be before or equal to the end date.');

            return Command::FAILURE;
        }

        $accounts = MetaAdAccount::query()
            ->where('is_active', true)
            ->when(
                $this->option('account'),
                fn ($query, $accountId) => $query->whereKey($accountId),
            )
            ->get();

        if ($accounts->isEmpty()) {
            $this->warn('No active Meta ad accounts matched the request.');

            return Command::SUCCESS;
        }

        foreach ($accounts as $account) {
            $run = $service->queue($account, $dateFrom, $dateTo, 'scheduled');
            $this->line("Queued sync run {$run->id} for {$account->name}.");
        }

        return Command::SUCCESS;
    },
)->purpose('Queue Meta campaign and daily insight synchronization');

Schedule::command('meta:sync')->everyFiveMinutes()->withoutOverlapping();
