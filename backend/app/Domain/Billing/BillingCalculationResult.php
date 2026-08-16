<?php

namespace App\Domain\Billing;

final readonly class BillingCalculationResult
{
    public function __construct(
        public string $totalSpend,
        public int $totalLeads,
        public string $actualCpl,
        public string $fixedBillingCpl,
        public string $baseBilling,
        public string $gstPercentage,
        public string $gstAmount,
        public string $customAmountPerLead,
        public string $previousBalance,
        public string $additionalCharges,
        public string $discount,
        public string $subtotal,
        public string $totalPayable,
        public string $amountReceived,
        public string $balance,
    ) {}

    /**
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return [
            'total_spend' => $this->totalSpend,
            'total_leads' => $this->totalLeads,
            'actual_cpl' => $this->actualCpl,
            'fixed_billing_cpl' => $this->fixedBillingCpl,
            'base_billing' => $this->baseBilling,
            'gst_percentage' => $this->gstPercentage,
            'gst_amount' => $this->gstAmount,
            'custom_amount_per_lead' => $this->customAmountPerLead,
            'previous_balance' => $this->previousBalance,
            'additional_charges' => $this->additionalCharges,
            'discount' => $this->discount,
            'subtotal' => $this->subtotal,
            'total_payable' => $this->totalPayable,
            'amount_received' => $this->amountReceived,
            'balance' => $this->balance,
        ];
    }
}
