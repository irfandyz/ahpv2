<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderSchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'etd_est',
        'etd_act',
        'eta_est',
        'eta_act',
        'origin',
        'destination',
        'description',
    ];

    protected $casts = [
        'etd_est' => 'datetime',
        'etd_act' => 'datetime',
        'eta_est' => 'datetime',
        'eta_act' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
