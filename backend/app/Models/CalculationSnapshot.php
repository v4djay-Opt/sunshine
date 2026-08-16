<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalculationSnapshot extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'project_id',
        'campaign_id',
        'date_from',
        'date_to',
        'total_spend',
        'total_leads',
        'actual_cpl',
        'fixed_billing_cpl',
        'base_billing',
        'gst_percentage',
        'gst_amount',
        'previous_balance',
        'additional_charges',
        'discount',
        'subtotal',
        'total_payable',
        'amount_received',
        'balance',
        'source',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'date_from' => 'date',
            'date_to' => 'date',
            'total_spend' => 'decimal:2',
            'total_leads' => 'integer',
            'actual_cpl' => 'decimal:4',
            'fixed_billing_cpl' => 'decimal:2',
            'base_billing' => 'decimal:2',
            'gst_percentage' => 'decimal:2',
            'gst_amount' => 'decimal:2',
            'previous_balance' => 'decimal:2',
            'additional_charges' => 'decimal:2',
            'discount' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'total_payable' => 'decimal:2',
            'amount_received' => 'decimal:2',
            'balance' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
