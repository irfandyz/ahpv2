<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Driver extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'name',
        'phone',
        'email',
        'address',
        'license_number',
        'status',
    ];

    /**
     * Get the order costs for this driver.
     */
    public function orderCosts(): HasMany
    {
        return $this->hasMany(OrderCost::class);
    }

    /**
     * Get the orders for this driver through order costs.
     */
    public function orders()
    {
        return $this->hasManyThrough(Order::class, OrderCost::class, 'driver_id', 'id', 'id', 'order_id');
    }
}
