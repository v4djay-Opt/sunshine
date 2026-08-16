<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Campaign;
use App\Models\CampaignDailyMetric;
use App\Models\MetaAdAccount;
use App\Models\Payment;
use App\Models\Project;
use App\Models\User;
use App\Services\CampaignCalculationService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CalculationPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_preview_metrics_and_relevant_active_payments_for_a_period(): void
    {
        [$campaign, $otherCampaign, $admin] = $this->campaignFixture();
        Sanctum::actingAs($admin);

        CampaignDailyMetric::query()->create([
            'campaign_id' => $campaign->id,
            'metric_date' => '2026-08-01',
            'spend' => '100.00',
            'leads' => 2,
        ]);
        CampaignDailyMetric::query()->create([
            'campaign_id' => $campaign->id,
            'metric_date' => '2026-08-02',
            'spend' => '200.00',
            'leads' => 3,
        ]);
        CampaignDailyMetric::query()->create([
            'campaign_id' => $campaign->id,
            'metric_date' => '2026-07-31',
            'spend' => '999.00',
            'leads' => 10,
        ]);

        $this->payment($campaign, null, '100.00', '2026-08-01');
        $this->payment($campaign, $campaign, '50.00', '2026-08-02');
        $this->payment($campaign, $campaign, '300.00', '2026-08-02', 'void');
        $this->payment($campaign, $campaign, '400.00', '2026-07-31');
        $this->payment($campaign, $otherCampaign, '900.00', '2026-08-01');

        $response = $this->postJson("/api/campaigns/{$campaign->id}/calculation-preview", [
            'fixed_billing_cpl' => '100.00',
            'gst_percentage' => '18.00',
            'custom_amount_per_lead' => '29.20',
            'previous_balance' => '20.00',
            'additional_charges' => '10.00',
            'discount' => '5.00',
            'date_from' => '2026-08-01',
            'date_to' => '2026-08-02',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Calculation preview generated')
            ->assertJsonPath('data.payment_scope', 'project_and_campaign')
            ->assertJsonPath('data.calculation.total_spend', '300.00')
            ->assertJsonPath('data.calculation.total_leads', 5)
            ->assertJsonPath('data.calculation.actual_cpl', '60.0000')
            ->assertJsonPath('data.calculation.base_billing', '500.00')
            ->assertJsonPath('data.calculation.gst_amount', '54.00')
            ->assertJsonPath('data.calculation.subtotal', '505.00')
            ->assertJsonPath('data.calculation.total_payable', '525.00')
            ->assertJsonPath('data.calculation.amount_received', '150.00')
            ->assertJsonPath('data.calculation.balance', '375.00');

        $this->assertDatabaseCount('calculation_snapshots', 0);
    }

    public function test_billing_operator_can_preview_but_viewer_cannot(): void
    {
        [$campaign] = $this->campaignFixture();
        $payload = $this->validPayload();

        Sanctum::actingAs(User::factory()->create(['role' => UserRole::BillingOperator]));
        $this->postJson("/api/campaigns/{$campaign->id}/calculation-preview", $payload)
            ->assertOk();

        Sanctum::actingAs(User::factory()->create(['role' => UserRole::Viewer]));
        $this->postJson("/api/campaigns/{$campaign->id}/calculation-preview", $payload)
            ->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'You are not authorized to perform this action.');
    }

    public function test_excessive_discount_is_returned_as_a_validation_error(): void
    {
        [$campaign, , $admin] = $this->campaignFixture();
        Sanctum::actingAs($admin);

        CampaignDailyMetric::query()->create([
            'campaign_id' => $campaign->id,
            'metric_date' => '2026-08-01',
            'spend' => '100.00',
            'leads' => 1,
        ]);

        $this->postJson(
            "/api/campaigns/{$campaign->id}/calculation-preview",
            $this->validPayload(['discount' => '148.00']),
        )
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors' => ['discount']]);
    }

    public function test_preview_validates_dates_and_decimal_precision(): void
    {
        [$campaign, , $admin] = $this->campaignFixture();
        Sanctum::actingAs($admin);

        $this->postJson(
            "/api/campaigns/{$campaign->id}/calculation-preview",
            $this->validPayload([
                'fixed_billing_cpl' => '135.005',
                'date_from' => '2026-08-03',
                'date_to' => '2026-08-01',
            ]),
        )
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors' => ['fixed_billing_cpl', 'date_from', 'date_to']]);
    }

    public function test_campaign_without_billing_settings_uses_documented_defaults(): void
    {
        [$campaign] = $this->campaignFixture();
        CampaignDailyMetric::query()->create([
            'campaign_id' => $campaign->id,
            'metric_date' => '2026-08-01',
            'spend' => '45.00',
            'leads' => 3,
        ]);

        $result = $this->app->make(CampaignCalculationService::class)->calculate(
            $campaign,
            CarbonImmutable::create(2026, 8, 1),
            CarbonImmutable::create(2026, 8, 1),
        );

        $this->assertSame('45.00', $result->totalSpend);
        $this->assertSame(3, $result->totalLeads);
        $this->assertSame('15.0000', $result->actualCpl);
        $this->assertSame('17.70', $result->fixedBillingCpl);
        $this->assertSame('18.00', $result->gstPercentage);
        $this->assertSame('53.10', $result->totalPayable);
    }

    /**
     * @return array{Campaign, Campaign, User}
     */
    private function campaignFixture(): array
    {
        $project = Project::query()->create([
            'name' => 'Calculation Test Project',
            'status' => 'active',
        ]);
        $adAccount = MetaAdAccount::query()->create([
            'project_id' => $project->id,
            'meta_ad_account_id' => 'act_calculation_test',
            'name' => 'Calculation Test Account',
            'currency' => 'INR',
        ]);
        $campaign = Campaign::query()->create([
            'project_id' => $project->id,
            'meta_ad_account_id' => $adAccount->id,
            'meta_campaign_id' => 'calculation_campaign',
            'name' => 'Calculation Campaign',
            'status' => 'ACTIVE',
        ]);
        $otherCampaign = Campaign::query()->create([
            'project_id' => $project->id,
            'meta_ad_account_id' => $adAccount->id,
            'meta_campaign_id' => 'other_calculation_campaign',
            'name' => 'Other Calculation Campaign',
            'status' => 'ACTIVE',
        ]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        return [$campaign, $otherCampaign, $admin];
    }

    private function payment(
        Campaign $scopeCampaign,
        ?Campaign $campaign,
        string $amount,
        string $paymentDate,
        string $status = 'active',
    ): Payment {
        return Payment::query()->create([
            'project_id' => $scopeCampaign->project_id,
            'campaign_id' => $campaign?->id,
            'amount' => $amount,
            'payment_date' => $paymentDate,
            'status' => $status,
            'created_by' => User::factory()->create()->id,
        ]);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_replace([
            'fixed_billing_cpl' => '100.00',
            'gst_percentage' => '18.00',
            'custom_amount_per_lead' => '29.20',
            'previous_balance' => '0.00',
            'additional_charges' => '0.00',
            'discount' => '0.00',
            'date_from' => '2026-08-01',
            'date_to' => '2026-08-02',
        ], $overrides);
    }
}
