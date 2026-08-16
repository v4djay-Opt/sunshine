<?php

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'project_id' => [
                'nullable',
                'required_without:campaign_id',
                'integer',
                Rule::exists('projects', 'id'),
            ],
            'campaign_id' => [
                'nullable',
                'required_without:project_id',
                'integer',
                Rule::exists('campaigns', 'id'),
            ],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999.99', 'decimal:0,2'],
            'payment_date' => ['required', 'date_format:Y-m-d'],
            'payment_mode' => ['required', 'string', 'max:60'],
            'reference_number' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ];
    }
}
