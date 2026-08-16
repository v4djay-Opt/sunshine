<?php

namespace Tests\Unit;

use App\Domain\Billing\BillingCalculationInput;
use App\Domain\Billing\BillingCalculator;
use App\Domain\Billing\InvalidBillingCalculation;
use PHPUnit\Framework\TestCase;

class BillingCalculatorTest extends TestCase
{
    public function test_final_billing_cpl_is_actual_cpl_plus_tax_and_custom_amount(): void
    {
        $result = app(BillingCalculator::class)->calculate(new BillingCalculationInput(
            amountSpent: '1000.00',
            totalLeads: 10,
            fixedBillingCpl: '0.00',
            gstPercentage: '18.00',
            previousBalance: '0.00',
            additionalCharges: '0.00',
            discount: '0.00',
            amountReceived: '0.00',
            customAmountPerLead: '20.00',
        ));

        $this->assertSame('100.0000', $result->actualCpl);
        $this->assertSame('180.00', $result->gstAmount);
        $this->assertSame('138.00', $result->fixedBillingCpl);
        $this->assertSame('1380.00', $result->baseBilling);
        $this->assertSame('1380.00', $result->totalPayable);
    }

    private BillingCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new BillingCalculator;
    }

    public function test_it_matches_the_documented_worked_example(): void
    {
        $result = $this->calculator->calculate(new BillingCalculationInput(
            amountSpent: '21648.00',
            totalLeads: 200,
            fixedBillingCpl: '135.00',
            gstPercentage: '18.00',
            previousBalance: '5000.00',
            additionalCharges: '0.00',
            discount: '0.00',
            amountReceived: '20000.00',
        ));

        $this->assertSame([
            'total_spend' => '21648.00',
            'total_leads' => 200,
            'actual_cpl' => '108.2400',
            'fixed_billing_cpl' => '127.72',
            'base_billing' => '25544.64',
            'gst_percentage' => '18.00',
            'gst_amount' => '3896.64',
            'custom_amount_per_lead' => '0.00',
            'previous_balance' => '5000.00',
            'additional_charges' => '0.00',
            'discount' => '0.00',
            'subtotal' => '25544.64',
            'total_payable' => '30544.64',
            'amount_received' => '20000.00',
            'balance' => '10544.64',
        ], $result->toArray());
    }

    public function test_zero_leads_never_divides_by_zero(): void
    {
        $result = $this->calculator->calculate($this->input(
            amountSpent: '999.99',
            totalLeads: 0,
            fixedBillingCpl: '135.05',
        ));

        $this->assertSame('0.0000', $result->actualCpl);
        $this->assertSame('999.99', $result->baseBilling);
        $this->assertSame('0.00', $result->gstAmount);
    }

    public function test_decimal_intermediates_are_rounded_half_up_only_for_output(): void
    {
        $result = $this->calculator->calculate(new BillingCalculationInput(
            amountSpent: '10.00',
            totalLeads: 3,
            fixedBillingCpl: '135.05',
            gstPercentage: '18.00',
            previousBalance: '10.10',
            additionalCharges: '1.11',
            discount: '0.22',
            amountReceived: '100.00',
        ));

        $this->assertSame('3.3333', $result->actualCpl);
        $this->assertSame('11.80', $result->baseBilling);
        $this->assertSame('1.80', $result->gstAmount);
        $this->assertSame('12.69', $result->subtotal);
        $this->assertSame('22.79', $result->totalPayable);
        $this->assertSame('-77.21', $result->balance);
    }

    public function test_discount_can_reduce_subtotal_to_zero(): void
    {
        $result = $this->calculator->calculate(new BillingCalculationInput(
            amountSpent: '100.00',
            totalLeads: 1,
            fixedBillingCpl: '100.00',
            gstPercentage: '18.00',
            previousBalance: '0.00',
            additionalCharges: '2.00',
            discount: '120.00',
            amountReceived: '0.00',
        ));

        $this->assertSame('0.00', $result->subtotal);
        $this->assertSame('0.00', $result->balance);
    }

    public function test_discount_above_the_charge_total_is_rejected(): void
    {
        $this->expectException(InvalidBillingCalculation::class);
        $this->expectExceptionMessage('Discount cannot exceed');

        $this->calculator->calculate(new BillingCalculationInput(
            amountSpent: '100.00',
            totalLeads: 1,
            fixedBillingCpl: '100.00',
            gstPercentage: '18.00',
            previousBalance: '0.00',
            additionalCharges: '2.00',
            discount: '120.01',
            amountReceived: '0.00',
        ));
    }

    public function test_negative_values_and_gst_above_100_are_rejected(): void
    {
        try {
            $this->calculator->calculate($this->input(previousBalance: '-0.01'));
            $this->fail('Expected a negative previous balance to be rejected.');
        } catch (InvalidBillingCalculation $exception) {
            $this->assertSame('previous_balance', $exception->field);
        }

        try {
            $this->calculator->calculate($this->input(gstPercentage: '100.01'));
            $this->fail('Expected GST above 100 to be rejected.');
        } catch (InvalidBillingCalculation $exception) {
            $this->assertSame('gst_percentage', $exception->field);
        }
    }

    private function input(
        string $amountSpent = '0.00',
        int $totalLeads = 1,
        string $fixedBillingCpl = '0.00',
        string $gstPercentage = '18.00',
        string $previousBalance = '0.00',
        string $additionalCharges = '0.00',
        string $discount = '0.00',
        string $amountReceived = '0.00',
    ): BillingCalculationInput {
        return new BillingCalculationInput(
            amountSpent: $amountSpent,
            totalLeads: $totalLeads,
            fixedBillingCpl: $fixedBillingCpl,
            gstPercentage: $gstPercentage,
            previousBalance: $previousBalance,
            additionalCharges: $additionalCharges,
            discount: $discount,
            amountReceived: $amountReceived,
        );
    }
}
