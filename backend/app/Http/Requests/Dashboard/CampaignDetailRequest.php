<?php

namespace App\Http\Requests\Dashboard;

use App\Http\Requests\Dashboard\Concerns\HasDateFilterRules;
use Illuminate\Foundation\Http\FormRequest;

class CampaignDetailRequest extends FormRequest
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
        return $this->dateFilterRules();
    }
}
