<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VendorOrderCredit extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'total_cost',
        'created_by',
        'status',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relationships
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function vendorOrderCreditCostOrders(): HasMany
    {
        return $this->hasMany(VendorOrderCreditCostOrder::class);
    }

    public function vendorOrderCreditDetails(): HasMany
    {
        return $this->hasMany(VendorOrderCreditDetail::class);
    }

    /**
     * Get the total paid amount from approved payment details.
     */
    public function getTotalPaidAttribute(): int
    {
        return $this->vendorOrderCreditDetails()
            ->whereNotNull('approved_at')
            ->sum('amount');
    }

    /**
     * Get remaining payment amount.
     */
    public function getRemainingAmountAttribute(): int
    {
        return $this->total_cost - $this->total_paid;
    }

    /**
     * Check if payment is fully paid.
     */
    public function isFullyPaid(): bool
    {
        return $this->total_paid >= $this->total_cost;
    }

    /**
     * Get the vendor from the first order cost.
     */
    public function getVendorAttribute()
    {
        $firstCostOrder = $this->vendorOrderCreditCostOrders()->first();

        return $firstCostOrder?->orderCost?->vendor;
    }
}
