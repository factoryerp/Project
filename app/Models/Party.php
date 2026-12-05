<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Party extends Model
{
    use HasFactory;
    protected $fillable = [
        'name',
        'contact',
        'city',
        'freight_paid_by',
        'transporter_copy',
        'size_rate_adjustments',
        'gauge_rate_adjustments',
    ];

    protected $casts = [
        'transporter_copy' => 'boolean',
        'size_rate_adjustments' => 'array',
        'gauge_rate_adjustments' => 'array',
    ];

    public function sizeRateAdjustment(string $size): float
    {
        $adjustments = $this->size_rate_adjustments ?? [];
        $exactAdjustment = $this->findRateAdjustment($adjustments, $size);
        if ($exactAdjustment !== null) {
            return $exactAdjustment;
        }

        $dimensions = preg_split('/\s*(?:\*|x|×)\s*/iu', trim($size));
        $leadingDimension = $dimensions[0] ?? $size;

        return $this->findRateAdjustment($adjustments, $leadingDimension) ?? 0.0;
    }

    public function gaugeRateAdjustment(string $gauge): float
    {
        return $this->findRateAdjustment($this->gauge_rate_adjustments ?? [], $gauge) ?? 0.0;
    }

    private function findRateAdjustment(array $adjustments, string $key): ?float
    {
        $normalize = static function (string $value): string {
            $value = strtr(trim($value), ['½' => '.5', '¼' => '.25', '¾' => '.75']);

            return is_numeric($value) ? (string) ((float) $value) : mb_strtolower($value);
        };

        foreach ($adjustments as $configuredKey => $amount) {
            if ($normalize((string) $configuredKey) === $normalize($key)) {
                return (float) $amount;
            }
        }

        return null;
    }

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
