<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaign_billing_settings', function (Blueprint $table): void {
            $table->decimal('custom_amount_per_lead', 14, 2)->default(0)->after('gst_percentage');
        });
    }

    public function down(): void
    {
        Schema::table('campaign_billing_settings', function (Blueprint $table): void {
            $table->dropColumn('custom_amount_per_lead');
        });
    }
};
