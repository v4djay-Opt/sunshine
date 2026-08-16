<?php

namespace App\Http\Controllers\Api;

use App\Domain\Billing\InvalidBillingCalculation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Billing\CalculationPreviewRequest;
use App\Models\Campaign;
use App\Services\CampaignCalculationService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class CalculationPreviewController extends Controller
{
    public function __invoke(
        CalculationPreviewRequest $request,
        Campaign $campaign,
        CampaignCalculationService $calculationService,
    ): JsonResponse {
        $validated = $request->validated();
        $dateFrom = CarbonImmutable::createFromFormat('!Y-m-d', $validated['date_from']);
        $dateTo = CarbonImmutable::createFromFormat('!Y-m-d', $validated['date_to']);

        try {
            $result = $calculationService->calculate(
                campaign: $campaign,
                dateFrom: $dateFrom,
                dateTo: $dateTo,
                billingOverrides: $request->safe()->except(['date_from', 'date_to']),
            );
        } catch (InvalidBillingCalculation $exception) {
            throw ValidationException::withMessages([
                $exception->field => [$exception->getMessage()],
            ]);
        }

        return $this->success([
            'campaign' => [
                'id' => $campaign->id,
                'name' => $campaign->name,
            ],
            'date_from' => $dateFrom->toDateString(),
            'date_to' => $dateTo->toDateString(),
            'payment_scope' => 'project_and_campaign',
            'calculation' => $result->toArray(),
        ], 'Calculation preview generated');
    }
}
