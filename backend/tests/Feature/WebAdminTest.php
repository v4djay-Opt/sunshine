<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Campaign;
use App\Models\CampaignBillingSetting;
use App\Models\CampaignDailyMetric;
use App\Models\MetaAdAccount;
use App\Models\Project;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_guest_is_redirected_to_the_web_login(): void
    {
        $this->get('/admin')
            ->assertRedirect('/login')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_admin_can_log_in_preview_and_save_master_billing_settings(): void
    {
        [$campaign, $admin] = $this->fixture();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get('/admin/campaigns')->assertOk()->assertSee('Web Billing Campaign');

        $this->put("/admin/campaigns/{$campaign->id}/billing", $this->billingPayload())
            ->assertRedirect(route('admin.campaigns.billing.edit', $campaign));

        $this->assertDatabaseHas('campaign_billing_settings', [
            'campaign_id' => $campaign->id,
            'custom_amount_per_lead' => '10.00',
            'updated_by' => $admin->id,
        ]);
    }

    public function test_viewer_can_view_dashboard_but_cannot_open_master_adjustments(): void
    {
        [$campaign, , $viewer] = $this->fixture();

        $this->actingAs($viewer)
            ->get('/admin')
            ->assertForbidden();

        $this->actingAs($viewer)
            ->get("/admin/campaigns/{$campaign->id}/billing")
            ->assertForbidden();
    }

    public function test_admin_can_recharge_a_shared_client_account(): void
    {
        [$campaign, $admin] = $this->fixture();

        $this->actingAs($admin)
            ->post("/admin/clients/{$campaign->project_id}/recharges", [
                'amount' => '5000.00',
                'payment_date' => '2026-08-10',
                'payment_mode' => 'upi',
                'reference_number' => 'GARVIT-001',
            ])
            ->assertRedirect("/admin/clients/{$campaign->project_id}");

        $this->get("/admin/clients/{$campaign->project_id}")
            ->assertOk()
            ->assertSee('Total recharge')
            ->assertSee('5,000.00');
    }

    public function test_admin_can_create_a_client_account(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->post('/admin/clients', [
                'name' => 'Garvit Infra',
                'client_name' => 'Garvit Infra Private Limited',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('projects', ['name' => 'Garvit Infra']);
    }

    public function test_dashboard_groups_client_cards_by_selected_date_filter(): void
    {
        [, $admin] = $this->fixture();

        $this->actingAs($admin)
            ->get('/admin?date_filter=last_7_days')
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Web Billing Project')
            ->assertSee('Total leads');
    }

    public function test_admin_can_reset_operational_data_without_deleting_master_admin(): void
    {
        [$campaign, $admin] = $this->fixture();
        $client = User::factory()->create([
            'role' => UserRole::Client,
            'project_id' => $campaign->project_id,
        ]);

        $this->actingAs($admin)
            ->delete('/admin/system-reset', ['confirmation' => 'RESET'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseMissing('projects', ['id' => $campaign->project_id]);
        $this->assertDatabaseMissing('campaigns', ['id' => $campaign->id]);
        $this->assertDatabaseMissing('users', ['id' => $client->id]);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_client_can_view_only_the_safe_client_portal(): void
    {
        [$campaign] = $this->fixture();
        $client = User::factory()->create([
            'role' => UserRole::Client,
            'project_id' => $campaign->project_id,
        ]);

        $this->actingAs($client)
            ->get('/portal')
            ->assertOk()
            ->assertSee('Campaign performance')
            ->assertSee('Amount spent')
            ->assertSee('CPL')
            ->assertDontSee('Actual CPL')
            ->assertDontSee('Facebook connection');

        $this->actingAs($client)->get('/admin')->assertForbidden();
        $this->actingAs($client)->get('/')->assertRedirect(route('client.portal'));
        $this->actingAs($client)->get('/portal/recharges')->assertOk()->assertSee('Recharge history')->assertSee('Active recharge total');
    }

    /**
     * @return array{Campaign, User, User}
     */
    private function fixture(): array
    {
        CarbonImmutable::setTestNow('2026-08-10 12:00:00');
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $viewer = User::factory()->create(['role' => UserRole::Viewer]);
        $project = Project::query()->create([
            'name' => 'Web Billing Project',
            'status' => 'active',
        ]);
        $account = MetaAdAccount::query()->create([
            'project_id' => $project->id,
            'meta_ad_account_id' => 'act_web_billing',
            'name' => 'Web Billing Account',
            'currency' => 'INR',
        ]);
        $campaign = Campaign::query()->create([
            'project_id' => $project->id,
            'meta_ad_account_id' => $account->id,
            'meta_campaign_id' => 'web_billing_campaign',
            'name' => 'Web Billing Campaign',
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
            'custom_amount_per_lead' => '10.00',
            'previous_balance' => '10.00',
            'additional_charges' => '5.00',
            'discount' => '3.00',
            'internal_notes' => 'Original terms',
            'effective_from' => '2026-08-01',
            'created_by' => $admin->id,
        ]);

        return [$campaign, $admin, $viewer];
    }

    /**
     * @return array<string, string>
     */
    private function billingPayload(): array
    {
        return [
            'fixed_billing_cpl' => '120.00',
            'gst_percentage' => '18.00',
            'custom_amount_per_lead' => '10.00',
            'previous_balance' => '10.00',
            'additional_charges' => '5.00',
            'discount' => '3.00',
            'internal_notes' => 'Updated billing terms',
            'date_from' => '2026-08-10',
            'date_to' => '2026-08-10',
        ];
    }
}
