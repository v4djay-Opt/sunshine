<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Campaign;
use App\Models\CampaignBillingSetting;
use App\Models\CampaignDailyMetric;
use App\Models\MetaAdAccount;
use App\Models\Payment;
use App\Models\Project;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BillingWorkflowApiTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_admin_can_update_billing_settings_after_a_valid_preview_period(): void
    {
        [$campaign, $admin] = $this->fixture();
        Sanctum::actingAs($admin);

        $this->putJson("/api/campaigns/{$campaign->id}/billing-settings", $this->billingPayload())
            ->assertOk()
            ->assertJsonPath('message', 'Billing settings updated')
            ->assertJsonPath('data.settings.fixed_billing_cpl', '120.00')
            ->assertJsonPath('data.settings.internal_notes', 'Updated billing terms')
            ->assertJsonPath('data.calculation.total_leads', 2)
            ->assertJsonPath('data.calculation.base_billing', '240.00')
            ->assertJsonPath('data.calculation.total_payable', '252.00')
            ->assertJsonPath('data.calculation.balance', '252.00');

        $this->assertDatabaseCount('campaign_billing_settings', 1);
        $this->assertDatabaseHas('campaign_billing_settings', [
            'campaign_id' => $campaign->id,
            'fixed_billing_cpl' => '120.00',
            'updated_by' => $admin->id,
        ]);
    }

    public function test_billing_operator_can_write_but_viewer_cannot(): void
    {
        [$campaign, , $billingOperator, $viewer] = $this->fixture();

        Sanctum::actingAs($billingOperator);
        $this->putJson("/api/campaigns/{$campaign->id}/billing-settings", $this->billingPayload())
            ->assertOk();

        Sanctum::actingAs($viewer);
        $this->putJson("/api/campaigns/{$campaign->id}/billing-settings", $this->billingPayload())
            ->assertForbidden();
        $this->postJson('/api/payments', $this->paymentPayload($campaign))
            ->assertForbidden();
    }

    public function test_payment_can_be_recorded_listed_and_included_in_campaign_balance(): void
    {
        [$campaign, , $billingOperator, $viewer] = $this->fixture();
        Sanctum::actingAs($billingOperator);

        $paymentId = $this->postJson('/api/payments', $this->paymentPayload($campaign))
            ->assertCreated()
            ->assertJsonPath('message', 'Payment recorded')
            ->assertJsonPath('data.project.id', $campaign->project_id)
            ->assertJsonPath('data.campaign.id', $campaign->id)
            ->assertJsonPath('data.amount', '50.00')
            ->json('data.id');

        Sanctum::actingAs($viewer);
        $this->getJson("/api/payments?campaign_id={$campaign->id}&date_from=2026-08-10&date_to=2026-08-10")
            ->assertOk()
            ->assertJsonCount(1, 'data.payments')
            ->assertJsonPath('data.payments.0.id', $paymentId)
            ->assertJsonPath('meta.pagination.total', 1);

        $this->getJson("/api/campaigns/{$campaign->id}?date_filter=today")
            ->assertOk()
            ->assertJsonPath('data.calculation.amount_received', '50.00')
            ->assertJsonPath('data.calculation.balance', '68.00');
    }

    public function test_only_admin_can_void_payment_and_voided_amount_is_excluded(): void
    {
        [$campaign, $admin, $billingOperator] = $this->fixture();
        Sanctum::actingAs($billingOperator);
        $payment = Payment::query()->create([
            'project_id' => $campaign->project_id,
            'campaign_id' => $campaign->id,
            'amount' => '50.00',
            'payment_date' => '2026-08-10',
            'payment_mode' => 'bank_transfer',
            'status' => 'active',
            'created_by' => $billingOperator->id,
        ]);

        $this->postJson("/api/payments/{$payment->id}/void")->assertForbidden();

        Sanctum::actingAs($admin);
        $this->postJson("/api/payments/{$payment->id}/void")
            ->assertOk()
            ->assertJsonPath('data.status', 'void');

        $this->getJson("/api/campaigns/{$campaign->id}?date_filter=today")
            ->assertOk()
            ->assertJsonPath('data.calculation.amount_received', '0.00')
            ->assertJsonPath('data.calculation.balance', '118.00');
    }

    public function test_payment_rejects_project_campaign_mismatch_and_invalid_amount(): void
    {
        [$campaign, $admin] = $this->fixture();
        $otherProject = Project::query()->create([
            'name' => 'Other project',
            'status' => 'active',
        ]);
        Sanctum::actingAs($admin);

        $this->postJson('/api/payments', array_merge($this->paymentPayload($campaign), [
            'project_id' => $otherProject->id,
        ]))
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['project_id']]);

        $this->postJson('/api/payments', array_merge($this->paymentPayload($campaign), [
            'amount' => '0.00',
        ]))
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['amount']]);
    }

    /**
     * @return array{Campaign, User, User, User}
     */
    private function fixture(): array
    {
        CarbonImmutable::setTestNow('2026-08-10 12:00:00');
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $billingOperator = User::factory()->create(['role' => UserRole::BillingOperator]);
        $viewer = User::factory()->create(['role' => UserRole::Viewer]);
        $project = Project::query()->create([
            'name' => 'Billing Project',
            'status' => 'active',
        ]);
        $account = MetaAdAccount::query()->create([
            'project_id' => $project->id,
            'meta_ad_account_id' => 'act_billing_workflow',
            'name' => 'Billing Account',
            'currency' => 'INR',
        ]);
        $campaign = Campaign::query()->create([
            'project_id' => $project->id,
            'meta_ad_account_id' => $account->id,
            'meta_campaign_id' => 'billing_workflow_campaign',
            'name' => 'Billing Workflow Campaign',
            'status' => 'ACTIVE',
        ]);
        CampaignDailyMetric::query()->create([
            'campaign_id' => $campaign->id,
            'metric_date' => '2026-08-10',
            'spend' => '100.00',
            'leads' => 2,
            'impressions' => 1000,
            'reach' => 800,
            'clicks' => 50,
        ]);
        CampaignBillingSetting::query()->create([
            'campaign_id' => $campaign->id,
            'fixed_billing_cpl' => '100.00',
            'gst_percentage' => '18.00',
            'previous_balance' => '10.00',
            'additional_charges' => '5.00',
            'discount' => '3.00',
            'internal_notes' => 'Original terms',
            'effective_from' => '2026-08-01',
            'created_by' => $admin->id,
        ]);

        return [$campaign, $admin, $billingOperator, $viewer];
    }

    /**
     * @return array<string, string>
     */
    private function billingPayload(): array
    {
        return [
            'fixed_billing_cpl' => '120.00',
            'gst_percentage' => '18.00',
            'custom_amount_per_lead' => '61.00',
            'previous_balance' => '10.00',
            'additional_charges' => '5.00',
            'discount' => '3.00',
            'internal_notes' => 'Updated billing terms',
            'date_from' => '2026-08-10',
            'date_to' => '2026-08-10',
        ];
    }

    /**
     * @return array<string, int|string>
     */
    private function paymentPayload(Campaign $campaign): array
    {
        return [
            'campaign_id' => $campaign->id,
            'amount' => '50.00',
            'payment_date' => '2026-08-10',
            'payment_mode' => 'bank_transfer',
            'reference_number' => 'TEST-UTR-001',
            'notes' => 'Test payment',
        ];
    }
}
