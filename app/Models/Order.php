<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    use HasFactory;
    protected $fillable = [
        'party_id',
        'product_id',
        'weight',
        'soldweight',
        'soldedstock_ids',
        'soldedstock_weights',
        'soldquantity',
        'remainingweight',
        'notes',
        'status',
        'basic_rate',
        'size_rate_adjustment',
        'gauge_rate_adjustment',
        'final_rate',
        'tax_percent',
    ];

    protected $casts = [
        'soldedstock_ids' => 'array',  // Cast JSON to an array
        'soldedstock_weights' => 'array',     // Cast JSON to an array
    ];
    
    /**
     * Get the Party that owns the Order.
     */
    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    /**
     * Get the Product that owns the Order.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

     /**
     * Get the Billings for the Order.
     */
    public function billings(): HasMany
    {
        return $this->hasMany(Billing::class);
    }

}
