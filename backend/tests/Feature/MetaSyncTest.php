<?php

namespace Tests\Feature;

use App\Contracts\MetaMarketingClient;
use App\Enums\UserRole;
use App\Jobs\SyncMetaAdAccountJob;
use App\Models\Campaign;
use App\Models\CampaignDailyMetric;
use App\Models\MetaAdAccount;
use App\Models\MetaSyncRun;
use App\Models\Project;
use App\Models\User;
use App\Services\Meta\MetaSyncService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class MetaSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_queue_manual_sync_but_other_roles_cannot(): void
    {
        [$account, $admin] = $this->fixture();
        Queue::fake();
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/meta/sync', [
            'meta_ad_account_id' => $account->id,
            'date_from' => '2026-08-01',
            'date_to' => '2026-08-02',
        ]);

        $response
            ->assertStatus(202)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Sync queued')
            ->assertJsonPath('data.status', 'pending');

        $runId = $response->json('data.sync_run_id');

        $this->assertDatabaseHas('meta_sync_runs', [
            'id' => $runId,
            'meta_ad_account_id' => $account->id,
            'requested_by' => $admin->id,
            'sync_type' => 'manual',
            'status' => 'pending',
        ]);
        Queue::assertPushed(
            SyncMetaAdAccountJob::class,
            fn (SyncMetaAdAccountJob $job): bool => $job->syncRunId === $runId,
        );

        Sanctum::actingAs(User::factory()->create(['role' => UserRole::Viewer]));
        $this->postJson('/api/meta/sync', [
            'meta_ad_account_id' => $account->id,
            'date_from' => '2026-08-01',
            'date_to' => '2026-08-02',
        ])->assertForbidden();

        $this->assertDatabaseCount('meta_sync_runs', 1);
    }

    public function test_manual_sync_validates_active_account_and_date_order(): void
    {
        [$account, $admin] = $this->fixture();
        $account->update(['is_active' => false]);
        Sanctum::actingAs($admin);

        $this->postJson('/api/meta/sync', [
            'meta_ad_account_id' => $account->id,
            'date_from' => '2026-08-03',
            'date_to' => '2026-08-01',
        ])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['meta_ad_account_id', 'date_from', 'date_to']]);
    }

    public function test_sync_service_upserts_campaigns_and_daily_metrics_idempotently(): void
    {
        [$account] = $this->fixture();
        $this->app->instance(MetaMarketingClient::class, $this->successfulClient());

        $firstRun = $this->createSyncRun($account);
        $service = $this->app->make(MetaSyncService::class);
        $result = $service->execute($firstRun);

        $this->assertSame('success', $result->status);
        $this->assertSame(1, $result->campaigns_synced);
        $this->assertSame(2, $result->metrics_synced);
        $this->assertNotNull($result->finished_at);
        $this->assertNotNull($account->fresh()->last_synced_at);
        $this->assertDatabaseHas('campaigns', [
            'meta_campaign_id' => 'meta_campaign_1',
            'name' => 'Lead Campaign',
            'status' => 'ACTIVE',
            'objective' => 'OUTCOME_LEADS',
        ]);

        $campaign = Campaign::query()->where('meta_campaign_id', 'meta_campaign_1')->firstOrFail();
        $this->assertNotNull($campaign->last_synced_at);
        $this->assertDatabaseHas('campaign_daily_metrics', [
            'campaign_id' => $campaign->id,
            'metric_date' => '2026-08-01 00:00:00',
            'spend' => 125.50,
            'leads' => 7,
            'impressions' => 5000,
            'clicks' => 100,
        ]);
        $this->assertDatabaseCount('campaign_daily_metrics', 2);

        $service->execute($this->createSyncRun($account));

        $this->assertDatabaseCount('campaigns', 1);
        $this->assertDatabaseCount('campaign_daily_metrics', 2);
        $this->assertIsArray($campaign->dailyMetrics()->firstOrFail()->raw_meta_payload);
    }

    public function test_failed_sync_records_safe_error_and_preserves_existing_metrics(): void
    {
        [$account] = $this->fixture();
        $campaign = Campaign::query()->create([
            'project_id' => $account->project_id,
            'meta_ad_account_id' => $account->id,
            'meta_campaign_id' => 'existing_campaign',
            'name' => 'Existing Campaign',
            'status' => 'ACTIVE',
        ]);
        CampaignDailyMetric::query()->create([
            'campaign_id' => $campaign->id,
            'metric_date' => '2026-08-01',
            'spend' => '50.00',
            'leads' => 2,
        ]);
        $this->app->instance(MetaMarketingClient::class, new class implements MetaMarketingClient
        {
            public function campaigns(MetaAdAccount $adAccount): iterable
            {
                throw new RuntimeException('Temporary Meta outage');
            }

            public function dailyInsights(
                MetaAdAccount $adAccount,
                CarbonImmutable $dateFrom,
                CarbonImmutable $dateTo,
            ): iterable {
                return [];
            }
        });

        $run = $this->createSyncRun($account);

        try {
            $this->app->make(MetaSyncService::class)->execute($run);
            $this->fail('Expected the Meta sync to fail.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Temporary Meta outage', $exception->getMessage());
        }

        $run->refresh();
        $this->assertSame('failed', $run->status);
        $this->assertSame('Temporary Meta outage', $run->error_message);
        $this->assertSame(RuntimeException::class, $run->raw_error['exception']);
        $this->assertDatabaseCount('campaign_daily_metrics', 1);
        $this->assertDatabaseHas('campaign_daily_metrics', [
            'campaign_id' => $campaign->id,
            'spend' => 50,
            'leads' => 2,
        ]);
    }

    public function test_authenticated_user_can_read_recent_and_latest_sync_status(): void
    {
        [$account, $admin] = $this->fixture();
        $run = $this->createSyncRun($account);
        $run->update([
            'status' => 'success',
            'started_at' => now()->subMinute(),
            'finished_at' => now(),
            'campaigns_synced' => 3,
            'metrics_synced' => 6,
        ]);
        Sanctum::actingAs($admin);

        $this->getJson('/api/sync-status')
            ->assertOk()
            ->assertJsonPath('data.recent_runs.0.id', $run->id)
            ->assertJsonPath('data.recent_runs.0.metrics_synced', 6)
            ->assertJsonPath('data.latest_by_account.0.meta_ad_account_id', $account->id)
            ->assertJsonPath('data.latest_by_account.0.latest_run.status', 'success');
    }

    public function test_sync_status_returns_json_unauthorized_without_accept_header(): void
    {
        $this->get('/api/sync-status')
            ->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Authentication is required.');
    }

    public function test_scheduled_command_queues_active_accounts(): void
    {
        [$account] = $this->fixture();
        Queue::fake();

        $this->artisan('meta:sync', [
            '--account' => $account->id,
            '--from' => '2026-08-01',
            '--to' => '2026-08-02',
        ])->assertSuccessful();

        $this->assertDatabaseHas('meta_sync_runs', [
            'meta_ad_account_id' => $account->id,
            'requested_by' => null,
            'sync_type' => 'scheduled',
            'status' => 'pending',
        ]);
        Queue::assertPushed(SyncMetaAdAccountJob::class);
    }

    /**
     * @return array{MetaAdAccount, User}
     */
    private function fixture(): array
    {
        $project = Project::query()->create([
            'name' => 'Meta Sync Project',
            'status' => 'active',
        ]);
        $account = MetaAdAccount::query()->create([
            'project_id' => $project->id,
            'meta_ad_account_id' => 'act_meta_sync_test',
            'name' => 'Meta Sync Account',
            'currency' => 'INR',
            'is_active' => true,
        ]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        return [$account, $admin];
    }

    private function createSyncRun(MetaAdAccount $account): MetaSyncRun
    {
        return MetaSyncRun::query()->create([
            'meta_ad_account_id' => $account->id,
            'sync_type' => 'manual',
            'date_from' => '2026-08-01',
            'date_to' => '2026-08-02',
            'status' => 'pending',
        ]);
    }

    private function successfulClient(): MetaMarketingClient
    {
        return new class implements MetaMarketingClient
        {
            public function campaigns(MetaAdAccount $adAccount): iterable
            {
                return [[
                    'id' => 'meta_campaign_1',
                    'name' => 'Lead Campaign',
                    'status' => 'PAUSED',
                    'effective_status' => 'ACTIVE',
                    'objective' => 'OUTCOME_LEADS',
                    'start_time' => '2026-07-01T00:00:00+0000',
                ]];
            }

            public function dailyInsights(
                MetaAdAccount $adAccount,
                CarbonImmutable $dateFrom,
                CarbonImmutable $dateTo,
            ): iterable {
                return [
                    [
                        'campaign_id' => 'meta_campaign_1',
                        'campaign_name' => 'Lead Campaign',
                        'date_start' => '2026-08-01',
                        'date_stop' => '2026-08-01',
                        'spend' => '125.50',
                        'impressions' => '5000',
                        'reach' => '4000',
                        'clicks' => '100',
                        'cpc' => '1.255',
                        'cpm' => '25.10',
                        'ctr' => '2.00',
                        'actions' => [
                            ['action_type' => 'lead', 'value' => '7'],
                        ],
                    ],
                    [
                        'campaign_id' => 'meta_campaign_1',
                        'campaign_name' => 'Lead Campaign',
                        'date_start' => '2026-08-02',
                        'date_stop' => '2026-08-02',
                        'spend' => '100.00',
                        'impressions' => '4000',
                        'reach' => '3200',
                        'clicks' => '80',
                        'cpc' => '1.25',
                        'cpm' => '25.00',
                        'ctr' => '2.00',
                        'actions' => [],
                    ],
                ];
            }
        };
    }
}
