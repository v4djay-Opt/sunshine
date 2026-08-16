<?php

namespace App\Http\Requests\Meta;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ManualMetaSyncRequest extends FormRequest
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
            'meta_ad_account_id' => [
                'required',
                'integer',
                Rule::exists('meta_ad_accounts', 'id')
                    ->where(static fn (Builder $query): Builder => $query->where('is_active', true)),
            ],
            'date_from' => ['required', 'date_format:Y-m-d', 'before_or_equal:date_to'],
            'date_to' => ['required', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ];
    }
}
