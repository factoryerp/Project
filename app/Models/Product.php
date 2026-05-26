<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    // use HasFactory, SoftDeletes;
    use HasFactory;
    protected $fillable = ['quality','gauge','size', 'remainingquantity', 'remainingweight'];

    /**
     * Get the Stocks for the Product.
     */
    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    /**
     * Get the Orders for the Party.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
