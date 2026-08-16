<?php

namespace App\Domain\Billing;

final readonly class BillingCalculationInput
{
    public function __construct(
        public string $amountSpent,
        public int $totalLeads,
        public string $fixedBillingCpl,
        public string $gstPercentage,
        public string $previousBalance,
        public string $additionalCharges,
        public string $discount,
        public string $amountReceived,
        public string $customAmountPerLead = '0.00',
    ) {}
}
