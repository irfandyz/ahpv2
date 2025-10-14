<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OverheadImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'overhead_id',
        'image',
    ];

    protected $appends = [
        'image_url',
    ];

    /**
     * Get the overhead that owns the image.
     */
    public function overhead(): BelongsTo
    {
        return $this->belongsTo(Overhead::class);
    }

    /**
     * Get the full image URL.
     */
    public function getImageUrlAttribute(): string
    {
        return asset('storage/' . $this->image);
    }

    /**
     * Get the image path.
     */
    public function getImagePathAttribute(): string
    {
        return storage_path('app/public/' . $this->image);
    }

    /**
     * Check if the image exists.
     */
    public function imageExists(): bool
    {
        return file_exists($this->image_path);
    }

    /**
     * Get the image file size in bytes.
     */
    public function getImageSizeAttribute(): int
    {
        if ($this->imageExists()) {
            return filesize($this->image_path);
        }
        
        return 0;
    }

    /**
     * Get the formatted image file size.
     */
    public function getFormattedImageSizeAttribute(): string
    {
        $bytes = $this->image_size;
        
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        } elseif ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        } else {
            return $bytes . ' bytes';
        }
    }

    /**
     * Get the image file extension.
     */
    public function getImageExtensionAttribute(): string
    {
        return pathinfo($this->image, PATHINFO_EXTENSION);
    }

    /**
     * Get the image file name without extension.
     */
    public function getImageNameAttribute(): string
    {
        return pathinfo($this->image, PATHINFO_FILENAME);
    }

    /**
     * Get the image MIME type.
     */
    public function getImageMimeTypeAttribute(): string
    {
        if ($this->imageExists()) {
            return mime_content_type($this->image_path);
        }
        
        return 'application/octet-stream';
    }

    /**
     * Check if the image is a valid image file.
     */
    public function isValidImage(): bool
    {
        $validExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $extension = strtolower($this->image_extension);
        
        return in_array($extension, $validExtensions);
    }

    /**
     * Get the image dimensions if it's a valid image.
     */
    public function getImageDimensionsAttribute(): ?array
    {
        if ($this->isValidImage() && $this->imageExists()) {
            $imageInfo = getimagesize($this->image_path);
            
            if ($imageInfo !== false) {
                return [
                    'width' => $imageInfo[0],
                    'height' => $imageInfo[1],
                ];
            }
        }
        
        return null;
    }

    /**
     * Get the formatted image dimensions.
     */
    public function getFormattedImageDimensionsAttribute(): string
    {
        $dimensions = $this->image_dimensions;
        
        if ($dimensions) {
            return $dimensions['width'] . ' x ' . $dimensions['height'];
        }
        
        return 'Unknown';
    }
}