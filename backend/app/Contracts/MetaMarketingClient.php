<?php

namespace App\Contracts;

use App\Models\MetaAdAccount;
use Carbon\CarbonImmutable;

interface MetaMarketingClient
{
    /**
     * @return iterable<int, array<string, mixed>>
     */
    public function campaigns(MetaAdAccount $adAccount): iterable;

    /**
     * @return iterable<int, array<string, mixed>>
     */
    public function dailyInsights(
        MetaAdAccount $adAccount,
        CarbonImmutable $dateFrom,
        CarbonImmutable $dateTo,
    ): iterable;
}
