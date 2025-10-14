<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OverheadCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
    ];

    /**
     * Get the overheads for the category.
     */
    public function overheads(): HasMany
    {
        return $this->hasMany(Overhead::class);
    }

    /**
     * Get the formatted amount attribute.
     */
    public function getFormattedAmountAttribute(): string
    {
        return 'Rp ' . number_format($this->amount ?? 0, 0, ',', '.');
    }

    /**
     * Get the total amount for this category.
     */
    public function getTotalAmountAttribute(): int
    {
        return $this->overheads()->sum('amount');
    }

    /**
     * Get the overhead count for this category.
     */
    public function getOverheadCountAttribute(): int
    {
        return $this->overheads()->count();
    }
}
