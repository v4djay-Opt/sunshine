<?php

namespace App\Domain\Billing;

use Brick\Math\BigDecimal;
use Brick\Math\Exception\MathException;
use Brick\Math\RoundingMode;

class BillingCalculator
{
    private const MONEY_SCALE = 2;

    private const RATE_SCALE = 4;

    private const DIVISION_SCALE = 12;

    public function calculate(BillingCalculationInput $input): BillingCalculationResult
    {
        if ($input->totalLeads < 0) {
            throw new InvalidBillingCalculation('total_leads', 'Total leads cannot be negative.');
        }

        $amountSpent = $this->nonNegativeDecimal($input->amountSpent, 'amount_spent');
        $fixedBillingCpl = $this->nonNegativeDecimal($input->fixedBillingCpl, 'fixed_billing_cpl');
        $gstPercentage = $this->nonNegativeDecimal($input->gstPercentage, 'gst_percentage');
        $customAmountPerLead = $this->nonNegativeDecimal($input->customAmountPerLead, 'custom_amount_per_lead');
        $previousBalance = $this->nonNegativeDecimal($input->previousBalance, 'previous_balance');
        $additionalCharges = $this->nonNegativeDecimal($input->additionalCharges, 'additional_charges');
        $discount = $this->nonNegativeDecimal($input->discount, 'discount');
        $amountReceived = $this->nonNegativeDecimal($input->amountReceived, 'amount_received');

        if ($gstPercentage->isGreaterThan(100)) {
            throw new InvalidBillingCalculation('gst_percentage', 'GST percentage cannot exceed 100.');
        }

        $actualCpl = $input->totalLeads === 0
            ? BigDecimal::zero()
            : $amountSpent->dividedBy($input->totalLeads, self::DIVISION_SCALE, RoundingMode::HalfUp);

        $taxPerLead = $actualCpl
            ->multipliedBy($gstPercentage)
            ->dividedBy(100, self::DIVISION_SCALE, RoundingMode::HalfUp);
        $calculatedBillingCpl = $actualCpl->plus($taxPerLead)->plus($customAmountPerLead);
        $baseBilling = $input->totalLeads === 0
            ? $amountSpent
            : $calculatedBillingCpl->multipliedBy($input->totalLeads);
        $gstAmount = $taxPerLead->multipliedBy($input->totalLeads);
        $maximumDiscount = $baseBilling->plus($additionalCharges);

        if ($discount->isGreaterThan($maximumDiscount)) {
            throw new InvalidBillingCalculation(
                'discount',
                'Discount cannot exceed billing and additional charges combined.',
            );
        }

        $subtotal = $maximumDiscount->minus($discount);
        $totalPayable = $previousBalance->plus($subtotal);
        $balance = $totalPayable->minus($amountReceived);

        return new BillingCalculationResult(
            totalSpend: $this->money($amountSpent),
            totalLeads: $input->totalLeads,
            actualCpl: $this->rate($actualCpl),
            fixedBillingCpl: $this->money($calculatedBillingCpl),
            baseBilling: $this->money($baseBilling),
            gstPercentage: $this->money($gstPercentage),
            gstAmount: $this->money($gstAmount),
            customAmountPerLead: $this->money($customAmountPerLead),
            previousBalance: $this->money($previousBalance),
            additionalCharges: $this->money($additionalCharges),
            discount: $this->money($discount),
            subtotal: $this->money($subtotal),
            totalPayable: $this->money($totalPayable),
            amountReceived: $this->money($amountReceived),
            balance: $this->money($balance),
        );
    }

    private function nonNegativeDecimal(string $value, string $field): BigDecimal
    {
        try {
            $decimal = BigDecimal::of($value);
        } catch (MathException) {
            throw new InvalidBillingCalculation($field, "{$field} must be a valid decimal number.");
        }

        if ($decimal->isNegative()) {
            throw new InvalidBillingCalculation($field, "{$field} cannot be negative.");
        }

        return $decimal;
    }

    private function money(BigDecimal $value): string
    {
        return (string) $value->toScale(self::MONEY_SCALE, RoundingMode::HalfUp);
    }

    private function rate(BigDecimal $value): string
    {
        return (string) $value->toScale(self::RATE_SCALE, RoundingMode::HalfUp);
    }
}
