<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Overhead extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'date',
        'description',
        'amount',
        'category_id',
        'approved_by',
    ];

    protected $casts = [
        'date' => 'date',
        'amount' => 'integer',
    ];

    /**
     * Get the overhead images for the overhead.
     */
    public function images(): HasMany
    {
        return $this->hasMany(OverheadImage::class);
    }

    /**
     * Get the category that owns the overhead.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(OverheadCategory::class);
    }

    /**
     * Get the user who approved the overhead.
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Scope a query to only include overheads from a specific date range.
     */
    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }

    /**
     * Scope a query to only include overheads from a specific month.
     */
    public function scopeByMonth($query, $year, $month)
    {
        return $query->whereYear('date', $year)
                    ->whereMonth('date', $month);
    }

    /**
     * Scope a query to only include overheads from a specific year.
     */
    public function scopeByYear($query, $year)
    {
        return $query->whereYear('date', $year);
    }

    /**
     * Scope a query to only include overheads with amount greater than specified.
     */
    public function scopeWithAmountGreaterThan($query, $amount)
    {
        return $query->where('amount', '>', $amount);
    }

    /**
     * Scope a query to only include overheads with amount less than specified.
     */
    public function scopeWithAmountLessThan($query, $amount)
    {
        return $query->where('amount', '<', $amount);
    }

    /**
     * Get the formatted amount.
     */
    public function getFormattedAmountAttribute(): string
    {
        return 'IDR ' . number_format($this->amount ?? 0, 0, ',', '.');
    }

    /**
     * Get the overhead with its images.
     */
    public function withImages()
    {
        return $this->load('images');
    }

    /**
     * Get the total amount of overheads for a specific period.
     */
    public static function getTotalAmountForPeriod($startDate, $endDate): int
    {
        return static::byDateRange($startDate, $endDate)->sum('amount');
    }

    /**
     * Get the total amount of overheads for a specific month.
     */
    public static function getTotalAmountForMonth($year, $month): int
    {
        return static::byMonth($year, $month)->sum('amount');
    }

    /**
     * Get the total amount of overheads for a specific year.
     */
    public static function getTotalAmountForYear($year): int
    {
        return static::byYear($year)->sum('amount');
    }

    /**
     * Get the average amount of overheads for a specific period.
     */
    public static function getAverageAmountForPeriod($startDate, $endDate): float
    {
        return static::byDateRange($startDate, $endDate)->avg('amount') ?? 0;
    }

    /**
     * Get the count of overheads for a specific period.
     */
    public static function getCountForPeriod($startDate, $endDate): int
    {
        return static::byDateRange($startDate, $endDate)->count();
    }

    /**
     * Check if the current user can edit this overhead.
     */
    public function canBeEditedBy($userId): bool
    {
        return $this->approved_by === $userId;
    }

    /**
     * Check if the current user can delete this overhead.
     */
    public function canBeDeletedBy($userId): bool
    {
        return $this->approved_by === $userId;
    }

    /**
     * Get analytics data for overheads.
     */
    public static function getAnalyticsData(): array
    {
        $currentMonth = now()->month;
        $currentYear = now()->year;
        
        return [
            'total_count' => static::count(),
            'total_amount' => static::sum('amount'),
            'this_month_count' => static::byMonth($currentYear, $currentMonth)->count(),
            'this_month_amount' => static::byMonth($currentYear, $currentMonth)->sum('amount'),
            'this_year_count' => static::byYear($currentYear)->count(),
            'this_year_amount' => static::byYear($currentYear)->sum('amount'),
        ];
    }
}