<?php

namespace App\Http\Requests\Dashboard;

use App\Http\Requests\Dashboard\Concerns\HasDateFilterRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DashboardSummaryRequest extends FormRequest
{
    use HasDateFilterRules;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge($this->dateFilterRules(), [
            'project_id' => ['sometimes', 'integer', Rule::exists('projects', 'id')],
            'meta_ad_account_id' => ['sometimes', 'integer', Rule::exists('meta_ad_accounts', 'id')],
        ]);
    }
}
