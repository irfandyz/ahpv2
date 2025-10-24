<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceListVendor extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'vendor_id',
        'origin',
        'destination',
        'price_per_kg',
        'price_per_unit',
        'unit_type',
        'min_weight_kg',
        'description',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'price_per_kg' => 'integer',
        'price_per_unit' => 'integer',
        'min_weight_kg' => 'integer',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<string>
     */
    protected $appends = [
        'formatted_price_per_kg',
        'formatted_price_per_unit',
    ];

    /**
     * Get the vendor that owns the price list.
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /**
     * Format price per kg as currency.
     */
    public function getFormattedPricePerKgAttribute(): string
    {
        return 'Rp ' . number_format($this->price_per_kg, 0, ',', '.');
    }

    /**
     * Format price per unit as currency.
     */
    public function getFormattedPricePerUnitAttribute(): string
    {
        return 'Rp ' . number_format($this->price_per_unit, 0, ',', '.');
    }

    /**
     * Get the route key name.
     */
    public function getRouteKeyName(): string
    {
        return 'id';
    }
}
