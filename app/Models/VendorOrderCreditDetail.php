<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorOrderCreditDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_order_credit_id',
        'description',
        'date',
        'amount',
        'file',
        'approved_by',
        'approval_note',
        'approval_file',
        'approved_at',
    ];

    protected $casts = [
        'date' => 'date',
        'approved_at' => 'date',
        'amount' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relationships
    public function vendorOrderCredit(): BelongsTo
    {
        return $this->belongsTo(VendorOrderCredit::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Check if the payment detail is approved.
     */
    public function isApproved(): bool
    {
        return !is_null($this->approved_at);
    }
}
