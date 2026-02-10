<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class NewsFile extends Model
{
    use HasFactory;

    protected $fillable = [
        'news_id',
        'file',
        'original_name',
        'alt_text',
        'type',
        'sort_order'
    ];

    /**
     * Attributes that should be appended on array / JSON.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'full_path',
        'formatted_file_size',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Get the news that owns the file.
     */
    public function news(): BelongsTo
    {
        return $this->belongsTo(News::class);
    }

    /**
     * Scope a query to only include images.
     */
    public function scopeImages($query)
    {
        return $query->where('type', 'image');
    }

    /**
     * Scope a query to only include videos.
     */
    public function scopeVideos($query)
    {
        return $query->where('type', 'video');
    }

    /**
     * Scope a query to only include documents.
     */
    public function scopeDocuments($query)
    {
        return $query->where('type', 'document');
    }

    /**
     * Scope a query to order by sort order.
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order', 'asc');
    }

    /**
     * Get the full file path.
     */
    public function getFullPathAttribute()
    {
        return asset('storage/' . $this->file);
    }

    /**
     * Get the file size.
     */
    public function getFileSizeAttribute()
    {
        $filePath = storage_path('app/public/' . $this->file);
        if (file_exists($filePath)) {
            return filesize($filePath);
        }
        return 0;
    }

    /**
     * Get the formatted file size.
     */
    public function getFormattedFileSizeAttribute()
    {
        $bytes = $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }

    /**
     * Get the file extension.
     */
    public function getExtensionAttribute()
    {
        return pathinfo($this->file, PATHINFO_EXTENSION);
    }

    /**
     * Check if file is an image.
     */
    public function isImage()
    {
        return $this->type === 'image';
    }

    /**
     * Check if file is a video.
     */
    public function isVideo()
    {
        return $this->type === 'video';
    }

    /**
     * Check if file is a document.
     */
    public function isDocument()
    {
        return $this->type === 'document';
    }

    /**
     * Get the MIME type based on file extension.
     */
    public function getMimeTypeAttribute()
    {
        $extension = $this->extension;
        $mimeTypes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'mp4' => 'video/mp4',
            'avi' => 'video/avi',
            'mov' => 'video/quicktime',
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ];

        return $mimeTypes[$extension] ?? 'application/octet-stream';
    }
}
