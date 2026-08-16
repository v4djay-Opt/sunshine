<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meta_connection_settings', function (Blueprint $table): void {
            $table->string('name', 120)->default('Primary connection')->after('id');
        });
        Schema::table('meta_ad_accounts', function (Blueprint $table): void {
            $table->foreignId('meta_connection_setting_id')->nullable()->after('project_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('meta_ad_accounts', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('meta_connection_setting_id');
        });
        Schema::table('meta_connection_settings', function (Blueprint $table): void {
            $table->dropColumn('name');
        });
    }
};
