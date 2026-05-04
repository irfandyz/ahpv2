<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Overhead extends Model
{
    use HasFactory;

    protected $fillable = [
        'date',
        'overhead_category_id',
        'amount',
        'expense_type',
        'description',
        'created_by',
    ];

    protected $casts = [
        'date' => 'date',
        'amount' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(OverheadCategory::class, 'overhead_category_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(OverheadAttachment::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
