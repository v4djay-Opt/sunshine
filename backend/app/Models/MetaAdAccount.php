<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MetaAdAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'meta_connection_setting_id',
        'meta_ad_account_id',
        'name',
        'currency',
        'timezone_name',
        'is_active',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_synced_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function metaConnectionSetting(): BelongsTo
    {
        return $this->belongsTo(MetaConnectionSetting::class);
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class);
    }

    public function syncRuns(): HasMany
    {
        return $this->hasMany(MetaSyncRun::class);
    }

    public function latestSyncRun(): HasOne
    {
        return $this->hasOne(MetaSyncRun::class)->latestOfMany();
    }
}
