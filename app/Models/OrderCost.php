<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderCost extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'moda',
        'type_unit',
        'type',
        'vendor_id',
        'vendor_plate_number',
        'vendor_driver_name',
        'fleet_id',
        'driver_id',
        'description',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relationships
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function fleet(): BelongsTo
    {
        return $this->belongsTo(Fleet::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function orderCostDetails(): HasMany
    {
        return $this->hasMany(OrderCostDetail::class);
    }

    public function invoiceOrderCosts(): HasMany
    {
        return $this->hasMany(InvoiceOrderCost::class);
    }

    public function vendorOrderCreditCostOrders(): HasMany
    {
        return $this->hasMany(VendorOrderCreditCostOrder::class);
    }

    /**
     * Get the total cost from order cost details.
     */
    public function getTotalCostAttribute(): int
    {
        return $this->orderCostDetails ? $this->orderCostDetails->sum('amount') : 0;
    }
}
