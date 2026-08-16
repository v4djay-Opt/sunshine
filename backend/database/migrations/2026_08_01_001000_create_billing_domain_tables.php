<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 160);
            $table->string('client_name', 160)->nullable();
            $table->string('status', 40)->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('meta_ad_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('meta_ad_account_id', 80)->unique();
            $table->string('name', 160);
            $table->char('currency', 3)->default('INR');
            $table->string('timezone_name', 80)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('campaigns', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('meta_ad_account_id')->constrained()->cascadeOnDelete();
            $table->string('meta_campaign_id', 80)->unique();
            $table->string('name');
            $table->string('status', 40)->index();
            $table->string('objective', 80)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('stopped_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('campaign_daily_metrics', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->date('metric_date');
            $table->decimal('spend', 14, 2)->default(0);
            $table->unsignedInteger('leads')->default(0);
            $table->unsignedInteger('impressions')->default(0);
            $table->unsignedInteger('reach')->default(0);
            $table->unsignedInteger('clicks')->default(0);
            $table->decimal('cpc', 14, 4)->nullable();
            $table->decimal('cpm', 14, 4)->nullable();
            $table->decimal('ctr', 10, 4)->nullable();
            $table->json('raw_meta_payload')->nullable();
            $table->timestamps();
            $table->unique(['campaign_id', 'metric_date']);
        });

        Schema::create('campaign_billing_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->decimal('fixed_billing_cpl', 14, 2)->default(0);
            $table->decimal('gst_percentage', 5, 2)->default(0);
            $table->decimal('previous_balance', 14, 2)->default(0);
            $table->decimal('additional_charges', 14, 2)->default(0);
            $table->decimal('discount', 14, 2)->default(0);
            $table->text('internal_notes')->nullable();
            $table->date('effective_from')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['campaign_id', 'effective_from']);
        });

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('campaign_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 14, 2);
            $table->date('payment_date')->index();
            $table->string('payment_mode', 60)->nullable();
            $table->string('reference_number', 120)->nullable()->index();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('calculation_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('campaign_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date_from')->nullable();
            $table->date('date_to')->nullable();
            $table->decimal('total_spend', 14, 2)->default(0);
            $table->unsignedInteger('total_leads')->default(0);
            $table->decimal('actual_cpl', 14, 4)->default(0);
            $table->decimal('fixed_billing_cpl', 14, 2)->default(0);
            $table->decimal('base_billing', 14, 2)->default(0);
            $table->decimal('gst_percentage', 5, 2)->default(0);
            $table->decimal('gst_amount', 14, 2)->default(0);
            $table->decimal('previous_balance', 14, 2)->default(0);
            $table->decimal('additional_charges', 14, 2)->default(0);
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('total_payable', 14, 2)->default(0);
            $table->decimal('amount_received', 14, 2)->default(0);
            $table->decimal('balance', 14, 2)->default(0);
            $table->string('source', 40)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['campaign_id', 'created_at']);
            $table->index(['project_id', 'created_at']);
        });

        Schema::create('meta_sync_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('meta_ad_account_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sync_type', 20);
            $table->date('date_from')->nullable();
            $table->date('date_to')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('campaigns_synced')->default(0);
            $table->unsignedInteger('metrics_synced')->default(0);
            $table->text('error_message')->nullable();
            $table->json('raw_error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meta_sync_runs');
        Schema::dropIfExists('calculation_snapshots');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('campaign_billing_settings');
        Schema::dropIfExists('campaign_daily_metrics');
        Schema::dropIfExists('campaigns');
        Schema::dropIfExists('meta_ad_accounts');
        Schema::dropIfExists('projects');
    }
};
