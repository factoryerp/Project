<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Billing extends Model
{
    use HasFactory;
    protected $fillable = [
        'bill_no',
        'party_id',
        'order_id',
        'quality',
        'size',
        'quantity',
        'weight',
        'stock_ids',
        'stock_weights',
        'billing_date',
        'notes',
        'status',
        'gauge',
        'rate',
        'amount',
        'tax_percent',
        'tax_amount',
        'grand_total',
        'freight_paid_by',
        'transporter_copy',
    ];
    
    protected $casts = [
        'stock_ids' => 'array',  // Cast JSON to an array
        'stock_weights' => 'array', // Cast JSON to an array
        'transporter_copy' => 'boolean',
    ];

    /**
     * Get the Party that owns the Billing.
     */
    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    /**
     * Get the Order that owns the Billing.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
