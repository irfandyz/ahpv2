<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class ExperienceFile extends Model
{
    use HasFactory;

    protected $fillable = [
        'experience_id',
        'file',
        'type',
    ];

    /**
     * Attributes that should be appended to the model's array form.
     */
    protected $appends = [
        'file_url',
    ];

    protected $casts = [
        'type' => 'string',
    ];

    public function experience(): BelongsTo
    {
        return $this->belongsTo(Experience::class);
    }

    public function getFileUrlAttribute(): string
    {
        // Use the current application URL as base to avoid APP_URL / path mismatches
        return URL::asset('storage/' . ltrim($this->file, '/'));
    }

    public function getFilePathAttribute(): string
    {
        return storage_path('app/public/' . $this->file);
    }

    public function isImage(): bool
    {
        return $this->type === 'image';
    }

    public function isVideo(): bool
    {
        return $this->type === 'video';
    }

    public function getFileExtension(): string
    {
        return pathinfo($this->file, PATHINFO_EXTENSION);
    }

    public function getFileSize(): int
    {
        if (file_exists($this->file_path)) {
            return filesize($this->file_path);
        }
        return 0;
    }

    public function getFormattedFileSize(): string
    {
        $bytes = $this->getFileSize();
        $units = ['B', 'KB', 'MB', 'GB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }
}
