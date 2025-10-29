<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorOrderCreditCostOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_order_credit_id',
        'order_cost_id',
        'total_cost',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relationships
    public function vendorOrderCredit(): BelongsTo
    {
        return $this->belongsTo(VendorOrderCredit::class);
    }

    public function orderCost(): BelongsTo
    {
        return $this->belongsTo(OrderCost::class);
    }
}
