<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OverheadAttachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'overhead_id',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
    ];

    protected $casts = [
        'file_size' => 'integer',
    ];

    public function overhead(): BelongsTo
    {
        return $this->belongsTo(Overhead::class);
    }
}
