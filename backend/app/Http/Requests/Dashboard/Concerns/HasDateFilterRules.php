<?php

namespace App\Http\Requests\Dashboard\Concerns;

use Illuminate\Validation\Rule;

trait HasDateFilterRules
{
    /**
     * @return array<string, array<int, mixed>>
     */
    protected function dateFilterRules(): array
    {
        return [
            'date_filter' => [
                'sometimes',
                Rule::in(['today', 'yesterday', 'last_5_days', 'last_7_days', 'this_month', 'lifetime', 'custom']),
            ],
            'date_from' => [
                'nullable',
                'required_if:date_filter,custom',
                'prohibited_unless:date_filter,custom',
                'date_format:Y-m-d',
                'before_or_equal:date_to',
            ],
            'date_to' => [
                'nullable',
                'required_if:date_filter,custom',
                'prohibited_unless:date_filter,custom',
                'date_format:Y-m-d',
                'after_or_equal:date_from',
            ],
        ];
    }
}
