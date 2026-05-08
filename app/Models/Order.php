<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'customer_id',
        'consignee_id',
        'industry_sector_id',
        'industry_sector_notes',
        'route_type',
        'route_notes',
        'load',
        'load_notes',
        'status',
        'payment_status',
        'sales_amount',
        'etd',
        'eta',
        'origin',
        'destination',
        'distance',
        'description',
        'created_by',
    ];

    protected $casts = [
        'etd' => 'date',
        'eta' => 'date',
    ];

    // Relationships
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function consignee(): BelongsTo
    {
        return $this->belongsTo(Consignee::class);
    }

    public function industrySector(): BelongsTo
    {
        return $this->belongsTo(IndustrySector::class);
    }


    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function orderCosts(): HasMany
    {
        return $this->hasMany(OrderCost::class);
    }

    public function orderSchedule(): HasOne
    {
        return $this->hasOne(OrderSchedule::class);
    }

    public function orderAttachments(): HasMany
    {
        return $this->hasMany(OrderAttachment::class);
    }

    public function orderChargeCanceled(): HasMany
    {
        return $this->hasMany(OrderChargeCanceled::class);
    }

    public function invoices(): BelongsToMany
    {
        return $this->belongsToMany(Invoice::class, 'invoice_orders')
                    ->withPivot(['amount', 'unit', 'description'])
                    ->withTimestamps();
    }
}
