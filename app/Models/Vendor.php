<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendor extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'company',
        'type',
        'address',
        'city',
        'pic',
        'title_pic',
        'phone',
        'moda',
        'fleet',
        'area_service_coverage',
        'due_date',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'due_date' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the order costs for this vendor.
     */
    public function orderCosts(): HasMany
    {
        return $this->hasMany(OrderCost::class);
    }

    /**
     * Get the price lists for this vendor.
     */
    public function priceLists(): HasMany
    {
        return $this->hasMany(PriceListVendor::class);
    }
}
