<?php

namespace App\Http\Controllers\Api;

use App\Domain\Billing\InvalidBillingCalculation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Billing\UpdateBillingSettingsRequest;
use App\Models\Campaign;
use App\Models\CampaignBillingSetting;
use App\Services\CampaignCalculationService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillingSettingsController extends Controller
{
    public function __invoke(
        UpdateBillingSettingsRequest $request,
        Campaign $campaign,
        CampaignCalculationService $calculationService,
    ): JsonResponse {
        $validated = $request->validated();
        $dateFrom = CarbonImmutable::createFromFormat('!Y-m-d', $validated['date_from']);
        $dateTo = CarbonImmutable::createFromFormat('!Y-m-d', $validated['date_to']);
        $values = $request->safe()->except(['date_from', 'date_to']);

        try {
            $calculation = $calculationService->calculate(
                campaign: $campaign,
                dateFrom: $dateFrom,
                dateTo: $dateTo,
                billingOverrides: collect($values)->except('internal_notes')->all(),
            );
        } catch (InvalidBillingCalculation $exception) {
            throw ValidationException::withMessages([
                $exception->field => [$exception->getMessage()],
            ]);
        }

        $settings = DB::transaction(function () use ($campaign, $request, $values, $dateFrom): CampaignBillingSetting {
            $settings = $campaign->latestBillingSetting()->lockForUpdate()->first();

            if ($settings) {
                $settings->fill($values);
                $settings->updated_by = $request->user()->id;
                $settings->save();

                return $settings->refresh();
            }

            return $campaign->billingSettings()->create(array_merge($values, [
                'effective_from' => $dateFrom->toDateString(),
                'created_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
            ]));
        });

        return $this->success([
            'settings' => $this->settingsData($settings),
            'date_from' => $dateFrom->toDateString(),
            'date_to' => $dateTo->toDateString(),
            'calculation' => $calculation->toArray(),
        ], 'Billing settings updated');
    }

    /**
     * @return array<string, mixed>
     */
    private function settingsData(CampaignBillingSetting $settings): array
    {
        return [
            'id' => $settings->id,
            'fixed_billing_cpl' => $settings->fixed_billing_cpl,
            'gst_percentage' => $settings->gst_percentage,
            'custom_amount_per_lead' => $settings->custom_amount_per_lead,
            'previous_balance' => $settings->previous_balance,
            'additional_charges' => $settings->additional_charges,
            'discount' => $settings->discount,
            'internal_notes' => $settings->internal_notes,
            'effective_from' => $settings->effective_from?->toDateString(),
            'updated_at' => $settings->updated_at?->toISOString(),
        ];
    }
}
