<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpeditionGoodDetail extends Model
{
    protected $fillable = [
        'expedition_good_id',
        'name',
        'quantity',
        'unit',
        'length',
        'width',
        'height',
        'remark',
        'total_volume',
        'type'
    ];

    protected $casts = [
        'total_volume' => 'float',
        'type' => 'string',
    ];

    /**
     * Get the expedition good that owns this detail.
     */
    public function expeditionGood(): BelongsTo
    {
        return $this->belongsTo(ExpeditionGood::class);
    }

    /**
     * Calculate volume based on type (quantity or volume)
     */
    public function calculateVolume(): float
    {
        if ($this->type === 'quantity') {
            // Use quantity as volume (assuming 1 unit = 1 volume unit)
            return (float) $this->quantity;
        } else {
            // Use LxWxH calculation
            $length = (float) ($this->length ?? 0);
            $width = (float) ($this->width ?? 0);
            $height = (float) ($this->height ?? 0);
            
            if ($length > 0 && $width > 0 && $height > 0) {
                return $length * $width * $height;
            }
            
            return 0.0;
        }
    }

    /**
     * Get the higher value between calculated volume and quantity
     */
    public function getHigherVolume(): float
    {
        $calculatedVolume = $this->calculateVolume();
        $quantityVolume = (float) $this->quantity;
        
        return max($calculatedVolume, $quantityVolume);
    }
}
