<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderCostDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_cost_id',
        'name',
        'amount',
        'description',
    ];

    // Relationships
    public function orderCost(): BelongsTo
    {
        return $this->belongsTo(OrderCost::class);
    }
}
