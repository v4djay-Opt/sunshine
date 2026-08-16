<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\CalculationSnapshot;
use App\Models\Campaign;
use App\Models\CampaignBillingSetting;
use App\Models\CampaignDailyMetric;
use App\Models\MetaAdAccount;
use App\Models\MetaSyncRun;
use App\Models\Payment;
use App\Models\Project;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardApiTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_dashboard_routes_require_authentication(): void
    {
        [$activeCampaign] = $this->fixture();

        $this->getJson('/api/dashboard/summary')->assertUnauthorized();
        $this->getJson('/api/campaigns')->assertUnauthorized();
        $this->getJson("/api/campaigns/{$activeCampaign->id}")->assertUnauthorized();
    }

    public function test_summary_uses_exact_campaign_billing_and_counts_payments_once(): void
    {
        [, , $viewer] = $this->fixture();
        Sanctum::actingAs($viewer);

        $this->getJson('/api/dashboard/summary?date_filter=today')
            ->assertOk()
            ->assertJsonPath('data.date_filter', 'today')
            ->assertJsonPath('data.date_from', '2026-08-10')
            ->assertJsonPath('data.date_to', '2026-08-10')
            ->assertJsonPath('data.totals.spend', '400.00')
            ->assertJsonPath('data.totals.leads', 5)
            ->assertJsonPath('data.totals.actual_cpl', '80.0000')
            ->assertJsonPath('data.totals.base_billing', '472.00')
            ->assertJsonPath('data.totals.gst_amount', '72.00')
            ->assertJsonPath('data.totals.previous_balance', '0.00')
            ->assertJsonPath('data.totals.additional_charges', '0.00')
            ->assertJsonPath('data.totals.discount', '0.00')
            ->assertJsonPath('data.totals.total_payable', '472.00')
            ->assertJsonPath('data.totals.amount_received', '100.00')
            ->assertJsonPath('data.totals.balance', '372.00');
    }

    public function test_campaign_list_supports_search_status_dates_and_pagination(): void
    {
        [, , $viewer] = $this->fixture();
        Sanctum::actingAs($viewer);

        $this->getJson('/api/campaigns?date_filter=today&search=Active&status=active&per_page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data.campaigns')
            ->assertJsonPath('data.campaigns.0.name', 'Active Leads')
            ->assertJsonPath('data.campaigns.0.status', 'ACTIVE')
            ->assertJsonPath('data.campaigns.0.metrics.spend', '100.00')
            ->assertJsonPath('data.campaigns.0.metrics.leads', 2)
            ->assertJsonPath('data.campaigns.0.metrics.cpc', '2.0000')
            ->assertJsonPath('data.campaigns.0.metrics.cpm', '100.0000')
            ->assertJsonPath('data.campaigns.0.metrics.ctr', '5.0000')
            ->assertJsonPath('data.campaigns.0.billing.total_payable', '118.00')
            ->assertJsonPath('data.campaigns.0.billing.amount_received', '70.00')
            ->assertJsonPath('data.campaigns.0.billing.balance', '48.00')
            ->assertJsonPath('meta.pagination.current_page', 1)
            ->assertJsonPath('meta.pagination.per_page', 1)
            ->assertJsonPath('meta.pagination.total', 1);

        $this->getJson('/api/campaigns?date_filter=custom&date_from=2026-08-09&date_to=2026-08-09&search=Active')
            ->assertOk()
            ->assertJsonPath('data.campaigns.0.metrics.spend', '200.00')
            ->assertJsonPath('data.campaigns.0.metrics.leads', 4);
    }

    public function test_campaign_detail_includes_billing_payments_snapshot_and_sync_status(): void
    {
        [$activeCampaign, , $viewer] = $this->fixture();
        Sanctum::actingAs($viewer);

        $this->getJson("/api/campaigns/{$activeCampaign->id}?date_filter=today")
            ->assertOk()
            ->assertJsonPath('data.id', $activeCampaign->id)
            ->assertJsonPath('data.billing_settings.fixed_billing_cpl', '59.00')
            ->assertJsonPath('data.billing_settings.internal_notes', 'Current billing terms')
            ->assertJsonPath('data.calculation.total_payable', '118.00')
            ->assertJsonPath('data.calculation.amount_received', '70.00')
            ->assertJsonCount(3, 'data.payments')
            ->assertJsonPath('data.latest_calculation_snapshot.source', 'manual')
            ->assertJsonPath('data.latest_calculation_snapshot.calculation.total_payable', '248.00')
            ->assertJsonPath('data.last_meta_sync.status', 'success')
            ->assertJsonPath('data.last_meta_sync.metrics_synced', 4);
    }

    public function test_lifetime_uses_earliest_filtered_metric_and_invalid_filters_are_rejected(): void
    {
        [, , $viewer] = $this->fixture();
        Sanctum::actingAs($viewer);

        $this->getJson('/api/dashboard/summary?date_filter=lifetime')
            ->assertOk()
            ->assertJsonPath('data.date_from', '2026-08-09')
            ->assertJsonPath('data.date_to', '2026-08-10');

        $this->getJson('/api/dashboard/summary?date_filter=custom')
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['date_from', 'date_to']]);

        $this->getJson('/api/campaigns?per_page=101')
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['per_page']]);
    }

    public function test_client_api_response_excludes_internal_billing_and_actual_cpl(): void
    {
        [$campaign] = $this->fixture();
        $client = User::factory()->create([
            'role' => UserRole::Client,
            'project_id' => $campaign->project_id,
        ]);
        Sanctum::actingAs($client);

        $this->getJson('/api/dashboard/summary?date_filter=today')
            ->assertOk()
            ->assertJsonPath('data.totals.spend', '400.00')
            ->assertJsonMissingPath('data.totals.actual_cpl')
            ->assertJsonMissingPath('data.totals.gst_amount');

        $this->getJson('/api/campaigns?date_filter=today')
            ->assertOk()
            ->assertJsonPath('data.campaigns.0.name', 'Active Leads')
            ->assertJsonMissingPath('data.campaigns.0.metrics.actual_cpl')
            ->assertJsonMissingPath('data.campaigns.0.metrics.ctr')
            ->assertJsonMissingPath('data.campaigns.0.meta_ad_account');

        $this->getJson("/api/campaigns/{$campaign->id}?date_filter=today")
            ->assertOk()
            ->assertJsonMissingPath('data.calculation')
            ->assertJsonMissingPath('data.billing_settings')
            ->assertJsonMissingPath('data.payments')
            ->assertJsonMissingPath('data.last_meta_sync');

        $this->getJson('/api/client/wallet')
            ->assertOk()
            ->assertJsonPath('data.total_recharged', '50.00')
            ->assertJsonPath('data.total_deducted', '708.00')
            ->assertJsonPath('data.available_balance', '-658.00');

        $this->getJson('/api/client/wallet?date_filter=last_5_days')
            ->assertOk()
            ->assertJsonPath('data.date_filter', 'last_5_days')
            ->assertJsonPath('data.date_from', '2026-08-06')
            ->assertJsonPath('data.date_to', '2026-08-10');
    }

    /**
     * @return array{Campaign, Campaign, User}
     */
    private function fixture(): array
    {
        CarbonImmutable::setTestNow('2026-08-10 12:00:00');
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $viewer = User::factory()->create(['role' => UserRole::Viewer]);
        $project = Project::query()->create([
            'name' => 'Dashboard Project',
            'status' => 'active',
        ]);
        $account = MetaAdAccount::query()->create([
            'project_id' => $project->id,
            'meta_ad_account_id' => 'act_dashboard_test',
            'name' => 'Dashboard Account',
            'currency' => 'INR',
            'last_synced_at' => now(),
        ]);
        $activeCampaign = Campaign::query()->create([
            'project_id' => $project->id,
            'meta_ad_account_id' => $account->id,
            'meta_campaign_id' => 'dashboard_active',
            'name' => 'Active Leads',
            'status' => 'ACTIVE',
            'objective' => 'OUTCOME_LEADS',
            'last_synced_at' => now(),
        ]);
        $pausedCampaign = Campaign::query()->create([
            'project_id' => $project->id,
            'meta_ad_account_id' => $account->id,
            'meta_campaign_id' => 'dashboard_paused',
            'name' => 'Paused Leads',
            'status' => 'PAUSED',
            'objective' => 'OUTCOME_LEADS',
            'last_synced_at' => now(),
        ]);

        $this->metric($activeCampaign, '2026-08-10', '100.00', 2, 1000, 800, 50);
        $this->metric($activeCampaign, '2026-08-09', '200.00', 4, 2000, 1600, 80);
        $this->metric($pausedCampaign, '2026-08-10', '300.00', 3, 3000, 2400, 60);

        CampaignBillingSetting::query()->create([
            'campaign_id' => $activeCampaign->id,
            'fixed_billing_cpl' => '100.00',
            'gst_percentage' => '18.00',
            'previous_balance' => '10.00',
            'additional_charges' => '5.00',
            'discount' => '3.00',
            'internal_notes' => 'Current billing terms',
            'effective_from' => '2026-08-01',
            'created_by' => $admin->id,
        ]);
        CampaignBillingSetting::query()->create([
            'campaign_id' => $pausedCampaign->id,
            'fixed_billing_cpl' => '50.00',
            'gst_percentage' => '18.00',
            'previous_balance' => '0.00',
            'additional_charges' => '0.00',
            'discount' => '0.00',
            'effective_from' => '2026-08-01',
            'created_by' => $admin->id,
        ]);

        $this->payment($project, null, $admin, '50.00', 'project-payment', 'active');
        $this->payment($project, $activeCampaign, $admin, '20.00', 'active-payment', 'active');
        $this->payment($project, $pausedCampaign, $admin, '30.00', 'paused-payment', 'active');
        $this->payment($project, $activeCampaign, $admin, '999.00', 'void-payment', 'void');

        CalculationSnapshot::query()->create([
            'project_id' => $project->id,
            'campaign_id' => $activeCampaign->id,
            'date_from' => '2026-08-10',
            'date_to' => '2026-08-10',
            'total_spend' => '100.00',
            'total_leads' => 2,
            'actual_cpl' => '50.0000',
            'base_billing' => '200.00',
            'gst_amount' => '36.00',
            'total_payable' => '248.00',
            'amount_received' => '70.00',
            'balance' => '178.00',
            'source' => 'manual',
            'created_by' => $admin->id,
            'created_at' => now(),
        ]);
        MetaSyncRun::query()->create([
            'meta_ad_account_id' => $account->id,
            'sync_type' => 'manual',
            'date_from' => '2026-08-09',
            'date_to' => '2026-08-10',
            'status' => 'success',
            'started_at' => now()->subMinute(),
            'finished_at' => now(),
            'campaigns_synced' => 2,
            'metrics_synced' => 4,
        ]);

        return [$activeCampaign, $pausedCampaign, $viewer];
    }

    private function metric(
        Campaign $campaign,
        string $date,
        string $spend,
        int $leads,
        int $impressions,
        int $reach,
        int $clicks,
    ): void {
        CampaignDailyMetric::query()->create([
            'campaign_id' => $campaign->id,
            'metric_date' => $date,
            'spend' => $spend,
            'leads' => $leads,
            'impressions' => $impressions,
            'reach' => $reach,
            'clicks' => $clicks,
        ]);
    }

    private function payment(
        Project $project,
        ?Campaign $campaign,
        User $creator,
        string $amount,
        string $reference,
        string $status,
    ): void {
        Payment::query()->create([
            'project_id' => $project->id,
            'campaign_id' => $campaign?->id,
            'amount' => $amount,
            'payment_date' => '2026-08-10',
            'payment_mode' => 'bank_transfer',
            'reference_number' => $reference,
            'status' => $status,
            'created_by' => $creator->id,
        ]);
    }
}
