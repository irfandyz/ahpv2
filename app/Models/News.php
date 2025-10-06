<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class News extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'content',
        'date',
        'author',
        'status',
        'is_featured'
    ];

    protected $casts = [
        'date' => 'date',
        'is_featured' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Get the files associated with the news.
     */
    public function files(): HasMany
    {
        return $this->hasMany(NewsFile::class);
    }

    /**
     * Get the images associated with the news.
     */
    public function images(): HasMany
    {
        return $this->hasMany(NewsFile::class)->where('type', 'image');
    }

    /**
     * Get the videos associated with the news.
     */
    public function videos(): HasMany
    {
        return $this->hasMany(NewsFile::class)->where('type', 'video');
    }

    /**
     * Get the documents associated with the news.
     */
    public function documents(): HasMany
    {
        return $this->hasMany(NewsFile::class)->where('type', 'document');
    }

    /**
     * Scope a query to only include published news.
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    /**
     * Scope a query to only include draft news.
     */
    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    /**
     * Scope a query to only include featured news.
     */
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    /**
     * Scope a query to order by date descending.
     */
    public function scopeLatest($query)
    {
        return $query->orderBy('date', 'desc');
    }

    /**
     * Get the news by date range.
     */
    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }

    /**
     * Get the news by author.
     */
    public function scopeByAuthor($query, $author)
    {
        return $query->where('author', $author);
    }

    /**
     * Get the formatted date.
     */
    public function getFormattedDateAttribute()
    {
        return $this->date->format('d F Y');
    }

    /**
     * Get the excerpt from content.
     */
    public function getExcerptAttribute()
    {
        return \Str::limit(strip_tags($this->content), 150);
    }

    /**
     * Check if news is published.
     */
    public function isPublished()
    {
        return $this->status === 'published';
    }

    /**
     * Check if news is draft.
     */
    public function isDraft()
    {
        return $this->status === 'draft';
    }

    /**
     * Check if news is featured.
     */
    public function isFeatured()
    {
        return $this->is_featured === true;
    }
}
