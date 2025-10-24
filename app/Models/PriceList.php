<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PriceList extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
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
