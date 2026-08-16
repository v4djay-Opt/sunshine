<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignBillingSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'campaign_id',
        'fixed_billing_cpl',
        'gst_percentage',
        'custom_amount_per_lead',
        'previous_balance',
        'additional_charges',
        'discount',
        'internal_notes',
        'effective_from',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'fixed_billing_cpl' => 'decimal:2',
            'gst_percentage' => 'decimal:2',
            'custom_amount_per_lead' => 'decimal:2',
            'previous_balance' => 'decimal:2',
            'additional_charges' => 'decimal:2',
            'discount' => 'decimal:2',
            'effective_from' => 'date',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
