<?php

namespace App\Domain\Dashboard;

use Carbon\CarbonImmutable;

final readonly class DashboardDateRange
{
    public function __construct(
        public string $filter,
        public CarbonImmutable $from,
        public CarbonImmutable $to,
    ) {}

    /**
     * @return array{date_filter: string, date_from: string, date_to: string}
     */
    public function toArray(): array
    {
        return [
            'date_filter' => $this->filter,
            'date_from' => $this->from->toDateString(),
            'date_to' => $this->to->toDateString(),
        ];
    }
}
