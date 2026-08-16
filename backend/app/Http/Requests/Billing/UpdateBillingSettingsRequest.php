<?php

namespace App\Http\Requests\Billing;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBillingSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $moneyRules = ['required', 'numeric', 'min:0', 'max:999999999999.99', 'decimal:0,2'];

        return [
            'fixed_billing_cpl' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99', 'decimal:0,2'],
            'gst_percentage' => ['required', 'numeric', 'between:0,100', 'decimal:0,2'],
            'custom_amount_per_lead' => $moneyRules,
            'previous_balance' => $moneyRules,
            'additional_charges' => $moneyRules,
            'discount' => $moneyRules,
            'internal_notes' => ['nullable', 'string', 'max:10000'],
            'date_from' => ['required', 'date_format:Y-m-d', 'before_or_equal:date_to'],
            'date_to' => ['required', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ];
    }
}
