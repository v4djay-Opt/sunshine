<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Campaign extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'meta_ad_account_id',
        'meta_campaign_id',
        'name',
        'status',
        'objective',
        'started_at',
        'stopped_at',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'stopped_at' => 'datetime',
            'last_synced_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function metaAdAccount(): BelongsTo
    {
        return $this->belongsTo(MetaAdAccount::class);
    }

    public function dailyMetrics(): HasMany
    {
        return $this->hasMany(CampaignDailyMetric::class);
    }

    public function billingSettings(): HasMany
    {
        return $this->hasMany(CampaignBillingSetting::class);
    }

    public function latestBillingSetting(): HasOne
    {
        return $this->hasOne(CampaignBillingSetting::class)->latestOfMany();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function calculationSnapshots(): HasMany
    {
        return $this->hasMany(CalculationSnapshot::class);
    }
}
