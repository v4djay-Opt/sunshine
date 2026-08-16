<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_documented_domain_tables_and_key_columns_exist(): void
    {
        $expectedTables = [
            'users',
            'projects',
            'meta_ad_accounts',
            'campaigns',
            'campaign_daily_metrics',
            'campaign_billing_settings',
            'payments',
            'calculation_snapshots',
            'meta_sync_runs',
            'personal_access_tokens',
        ];

        foreach ($expectedTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");
        }

        $this->assertTrue(Schema::hasColumns('users', ['role', 'is_active', 'last_login_at']));
        $this->assertTrue(Schema::hasColumns('campaign_daily_metrics', [
            'spend',
            'leads',
            'impressions',
            'reach',
            'clicks',
            'cpc',
            'cpm',
            'ctr',
        ]));
        $this->assertTrue(Schema::hasColumns('calculation_snapshots', [
            'base_billing',
            'gst_amount',
            'total_payable',
            'amount_received',
            'balance',
        ]));
    }

    public function test_demo_seeder_is_repeatable_and_builds_connected_sample_data(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseCount('projects', 1);
        $this->assertDatabaseCount('meta_ad_accounts', 1);
        $this->assertDatabaseCount('campaigns', 3);
        $this->assertDatabaseCount('campaign_daily_metrics', 42);
        $this->assertDatabaseCount('campaign_billing_settings', 3);
        $this->assertDatabaseCount('payments', 2);
        $this->assertDatabaseCount('meta_sync_runs', 1);

        $project = Project::query()->with('metaAdAccounts')->firstOrFail();
        $campaign = Campaign::query()
            ->with(['project', 'metaAdAccount', 'dailyMetrics', 'latestBillingSetting'])
            ->firstOrFail();

        $this->assertTrue($campaign->project->is($project));
        $this->assertTrue($campaign->metaAdAccount->is($project->metaAdAccounts->first()));
        $this->assertCount(14, $campaign->dailyMetrics);
        $this->assertNotNull($campaign->latestBillingSetting);
        $this->assertSame('135.00', $campaign->latestBillingSetting->fixed_billing_cpl);
    }

    public function test_health_endpoint_uses_the_standard_success_envelope(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertExactJson([
                'success' => true,
                'data' => ['status' => 'ok'],
                'message' => null,
                'meta' => [],
            ]);
    }
}
