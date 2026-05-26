<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Party extends Model
{
    use HasFactory;
    protected $fillable = ['name', 'contact'];

    /**
     * Get the Orders for the Party.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Get the Billings for the Party.
     */
    public function billings(): HasMany
    {
        return $this->hasMany(Billing::class);
    }
}
