<?php

namespace App\Services\Dashboard;

use App\Domain\Dashboard\DashboardDateRange;
use App\Models\Campaign;
use App\Models\CampaignDailyMetric;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class DashboardDateRangeResolver
{
    /**
     * @param  array<string, mixed>  $filters
     * @param  Builder<Campaign>  $campaignQuery
     */
    public function resolve(array $filters, Builder $campaignQuery): DashboardDateRange
    {
        $filter = $filters['date_filter'] ?? 'today';
        $today = CarbonImmutable::today();

        return match ($filter) {
            'yesterday' => new DashboardDateRange(
                $filter,
                $today->subDay(),
                $today->subDay(),
            ),
            'last_5_days' => new DashboardDateRange($filter, $today->subDays(4), $today),
            'last_7_days' => new DashboardDateRange($filter, $today->subDays(6), $today),
            'this_month' => new DashboardDateRange($filter, $today->startOfMonth(), $today),
            'lifetime' => new DashboardDateRange(
                $filter,
                $this->earliestMetricDate($campaignQuery) ?? $today,
                $today,
            ),
            'custom' => new DashboardDateRange(
                $filter,
                CarbonImmutable::createFromFormat('!Y-m-d', $filters['date_from']),
                CarbonImmutable::createFromFormat('!Y-m-d', $filters['date_to']),
            ),
            default => new DashboardDateRange('today', $today, $today),
        };
    }

    /**
     * @param  Builder<Campaign>  $campaignQuery
     */
    private function earliestMetricDate(Builder $campaignQuery): ?CarbonImmutable
    {
        $date = CampaignDailyMetric::query()
            ->whereIn('campaign_id', (clone $campaignQuery)->select('campaigns.id'))
            ->min('metric_date');

        return $date ? CarbonImmutable::parse($date)->startOfDay() : null;
    }
}
