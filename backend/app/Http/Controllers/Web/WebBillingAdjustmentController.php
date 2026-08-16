<?php

namespace App\Http\Controllers\Web;

use App\Domain\Billing\BillingCalculationResult;
use App\Domain\Billing\InvalidBillingCalculation;
use App\Http\Requests\Billing\UpdateBillingSettingsRequest;
use App\Models\Campaign;
use App\Services\CampaignCalculationService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WebBillingAdjustmentController
{
    /**
     * @var list<string>
     */
    private const BILLING_FIELDS = [
        'gst_percentage',
        'custom_amount_per_lead',
        'previous_balance',
        'additional_charges',
        'discount',
        'internal_notes',
    ];

    public function edit(Campaign $campaign): View
    {
        $campaign->load(['project:id,name', 'metaAdAccount:id,name', 'latestBillingSetting']);

        return $this->view($campaign, $this->defaultDraft($campaign));
    }

    public function preview(
        UpdateBillingSettingsRequest $request,
        Campaign $campaign,
        CampaignCalculationService $calculationService,
    ): View {
        [$draft, $dateFrom, $dateTo, $calculation] = $this->calculation(
            $request,
            $campaign,
            $calculationService,
        );
        $campaign->load(['project:id,name', 'metaAdAccount:id,name', 'latestBillingSetting']);

        return $this->view($campaign, $draft, $calculation->toArray(), $dateFrom, $dateTo);
    }

    public function update(
        UpdateBillingSettingsRequest $request,
        Campaign $campaign,
        CampaignCalculationService $calculationService,
    ): RedirectResponse {
        [$draft, $dateFrom] = $this->calculation(
            $request,
            $campaign,
            $calculationService,
        );

        DB::transaction(function () use ($campaign, $request, $draft, $dateFrom): void {
            $settings = $campaign->latestBillingSetting()->lockForUpdate()->first();
            $values = collect($draft)->only(self::BILLING_FIELDS)->all();

            if ($settings) {
                $settings->fill($values);
                $settings->updated_by = $request->user()->id;
                $settings->save();

                return;
            }

            $campaign->billingSettings()->create(array_merge($values, [
                'effective_from' => $dateFrom->toDateString(),
                'created_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
            ]));
        });

        return redirect()
            ->route('admin.campaigns.billing.edit', $campaign)
            ->with('status', 'Master billing settings saved. The mobile app will show them after refresh or reopen.');
    }

    /**
     * @return array{array<string, mixed>, CarbonImmutable, CarbonImmutable, BillingCalculationResult}
     */
    private function calculation(
        UpdateBillingSettingsRequest $request,
        Campaign $campaign,
        CampaignCalculationService $calculationService,
    ): array {
        $validated = $request->validated();
        $dateFrom = CarbonImmutable::createFromFormat('!Y-m-d', $validated['date_from']);
        $dateTo = CarbonImmutable::createFromFormat('!Y-m-d', $validated['date_to']);
        $draft = $request->safe()->only([
            ...self::BILLING_FIELDS,
            'date_from',
            'date_to',
        ]);

        try {
            $calculation = $calculationService->calculate(
                campaign: $campaign,
                dateFrom: $dateFrom,
                dateTo: $dateTo,
                billingOverrides: collect($draft)->except([
                    'internal_notes',
                    'date_from',
                    'date_to',
                ])->all(),
            );
        } catch (InvalidBillingCalculation $exception) {
            throw ValidationException::withMessages([
                $exception->field => [$exception->getMessage()],
            ]);
        }

        return [$draft, $dateFrom, $dateTo, $calculation];
    }

    /**
     * @param  array<string, mixed>  $draft
     * @param  array<string, int|string>|null  $preview
     */
    private function view(
        Campaign $campaign,
        array $draft,
        ?array $preview = null,
        ?CarbonImmutable $dateFrom = null,
        ?CarbonImmutable $dateTo = null,
    ): View {
        return view('admin.campaigns.billing', [
            'campaign' => $campaign,
            'draft' => $draft,
            'preview' => $preview,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultDraft(Campaign $campaign): array
    {
        $settings = $campaign->latestBillingSetting;
        $today = now();

        return [
            'gst_percentage' => $settings?->gst_percentage ?? '18.00',
            'custom_amount_per_lead' => $settings?->custom_amount_per_lead ?? '0.00',
            'previous_balance' => $settings?->previous_balance ?? '0.00',
            'additional_charges' => $settings?->additional_charges ?? '0.00',
            'discount' => $settings?->discount ?? '0.00',
            'internal_notes' => $settings?->internal_notes,
            'date_from' => $today->copy()->subDays(6)->toDateString(),
            'date_to' => $today->toDateString(),
        ];
    }
}
