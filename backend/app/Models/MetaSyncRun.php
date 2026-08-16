<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetaSyncRun extends Model
{
    use HasFactory;

    protected $fillable = [
        'meta_ad_account_id',
        'requested_by',
        'sync_type',
        'date_from',
        'date_to',
        'status',
        'started_at',
        'finished_at',
        'campaigns_synced',
        'metrics_synced',
        'error_message',
        'raw_error',
    ];

    protected function casts(): array
    {
        return [
            'date_from' => 'date',
            'date_to' => 'date',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'campaigns_synced' => 'integer',
            'metrics_synced' => 'integer',
            'raw_error' => 'array',
        ];
    }

    public function metaAdAccount(): BelongsTo
    {
        return $this->belongsTo(MetaAdAccount::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
