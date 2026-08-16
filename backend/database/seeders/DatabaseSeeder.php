<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Campaign;
use App\Models\CampaignBillingSetting;
use App\Models\CampaignDailyMetric;
use App\Models\MetaAdAccount;
use App\Models\MetaSyncRun;
use App\Models\Payment;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        DB::transaction(function (): void {
            $admin = User::query()->updateOrCreate(
                ['email' => 'admin@example.com'],
                [
                    'name' => 'Demo Admin',
                    'password' => Hash::make('password'),
                    'role' => UserRole::Admin,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );

            User::query()->updateOrCreate(
                ['email' => 'billing@example.com'],
                [
                    'name' => 'Demo Billing Operator',
                    'password' => Hash::make('password'),
                    'role' => UserRole::BillingOperator,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );

            User::query()->updateOrCreate(
                ['email' => 'viewer@example.com'],
                [
                    'name' => 'Demo Viewer',
                    'password' => Hash::make('password'),
                    'role' => UserRole::Viewer,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );

            $project = Project::query()->updateOrCreate(
                ['name' => 'Northstar Properties'],
                [
                    'client_name' => 'Northstar Properties Pvt Ltd',
                    'status' => 'active',
                    'notes' => 'Synthetic local development data only.',
                ],
            );

            $adAccount = MetaAdAccount::query()->updateOrCreate(
                ['meta_ad_account_id' => 'act_000000000000001'],
                [
                    'project_id' => $project->id,
                    'name' => 'Northstar Demo Ads',
                    'currency' => 'INR',
                    'timezone_name' => 'Asia/Kolkata',
                    'is_active' => true,
                    'last_synced_at' => now(),
                ],
            );

            $campaignDefinitions = [
                ['id' => 'demo_campaign_001', 'name' => 'City Centre Leads', 'status' => 'ACTIVE'],
                ['id' => 'demo_campaign_002', 'name' => 'Riverside Enquiries', 'status' => 'ACTIVE'],
                ['id' => 'demo_campaign_003', 'name' => 'Weekend Site Visits', 'status' => 'PAUSED'],
            ];

            $today = today();

            foreach ($campaignDefinitions as $campaignIndex => $definition) {
                $campaign = Campaign::query()->updateOrCreate(
                    ['meta_campaign_id' => $definition['id']],
                    [
                        'project_id' => $project->id,
                        'meta_ad_account_id' => $adAccount->id,
                        'name' => $definition['name'],
                        'status' => $definition['status'],
                        'objective' => 'OUTCOME_LEADS',
                        'started_at' => $today->copy()->subMonths(2),
                        'last_synced_at' => now(),
                    ],
                );

                for ($daysAgo = 13; $daysAgo >= 0; $daysAgo--) {
                    $metricDate = $today->copy()->subDays($daysAgo)->startOfDay();
                    $spend = 780 + ($campaignIndex * 145) + ((13 - $daysAgo) * 19.25);
                    $leads = 6 + $campaignIndex + ((13 - $daysAgo) % 5);
                    $clicks = 74 + ($campaignIndex * 11) + ((13 - $daysAgo) * 2);
                    $impressions = 4200 + ($campaignIndex * 550) + ((13 - $daysAgo) * 95);

                    CampaignDailyMetric::query()->updateOrCreate(
                        [
                            'campaign_id' => $campaign->id,
                            'metric_date' => $metricDate,
                        ],
                        [
                            'spend' => number_format($spend, 2, '.', ''),
                            'leads' => $leads,
                            'impressions' => $impressions,
                            'reach' => (int) round($impressions * 0.72),
                            'clicks' => $clicks,
                            'cpc' => number_format($spend / $clicks, 4, '.', ''),
                            'cpm' => number_format(($spend / $impressions) * 1000, 4, '.', ''),
                            'ctr' => number_format(($clicks / $impressions) * 100, 4, '.', ''),
                        ],
                    );
                }

                CampaignBillingSetting::query()->updateOrCreate(
                    [
                        'campaign_id' => $campaign->id,
                        'effective_from' => $today->copy()->startOfMonth()->startOfDay(),
                    ],
                    [
                        'fixed_billing_cpl' => 135 + ($campaignIndex * 10),
                        'gst_percentage' => 18,
                        'previous_balance' => $campaignIndex === 0 ? 5000 : 0,
                        'additional_charges' => $campaignIndex === 2 ? 1200 : 0,
                        'discount' => $campaignIndex === 1 ? 500 : 0,
                        'internal_notes' => 'Synthetic billing terms for local development.',
                        'created_by' => $admin->id,
                        'updated_by' => $admin->id,
                    ],
                );
            }

            $firstCampaign = Campaign::query()->where('meta_campaign_id', 'demo_campaign_001')->firstOrFail();

            Payment::query()->updateOrCreate(
                ['reference_number' => 'DEMO-UTR-001'],
                [
                    'project_id' => $project->id,
                    'campaign_id' => null,
                    'amount' => 25000,
                    'payment_date' => $today->copy()->subDays(5),
                    'payment_mode' => 'bank_transfer',
                    'notes' => 'Synthetic project payment.',
                    'status' => 'active',
                    'created_by' => $admin->id,
                ],
            );

            Payment::query()->updateOrCreate(
                ['reference_number' => 'DEMO-UPI-002'],
                [
                    'project_id' => $project->id,
                    'campaign_id' => $firstCampaign->id,
                    'amount' => 7500,
                    'payment_date' => $today->copy()->subDay(),
                    'payment_mode' => 'upi',
                    'notes' => 'Synthetic campaign payment.',
                    'status' => 'active',
                    'created_by' => $admin->id,
                ],
            );

            MetaSyncRun::query()->updateOrCreate(
                [
                    'meta_ad_account_id' => $adAccount->id,
                    'sync_type' => 'manual',
                    'date_from' => $today->copy()->subDays(13)->startOfDay(),
                    'date_to' => $today->copy()->startOfDay(),
                ],
                [
                    'requested_by' => $admin->id,
                    'status' => 'success',
                    'started_at' => now()->subMinute(),
                    'finished_at' => now(),
                    'campaigns_synced' => count($campaignDefinitions),
                    'metrics_synced' => count($campaignDefinitions) * 14,
                ],
            );
        });
    }
}
