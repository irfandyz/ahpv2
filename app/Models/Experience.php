<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Experience extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'month',
        'year',
        'date_start',
        'date_end',
        'title',
        'description',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'month' => 'integer',
        'year' => 'integer',
        'date_start' => 'date',
        'date_end' => 'date',
    ];

    /**
     * Get the files for the experience.
     */
    public function files(): HasMany
    {
        return $this->hasMany(ExperienceFile::class);
    }

    public function allFiles(): HasMany
    {
        return $this->hasMany(ExperienceFile::class);
    }

        public function images(): HasMany
    {
        return $this->hasMany(ExperienceFile::class)->where('type', 'image');
    }

    public function videos(): HasMany
    {
        return $this->hasMany(ExperienceFile::class)->where('type', 'video');
    }

    /**
     * Get the formatted month name.
     */
    public function getMonthNameAttribute(): string
    {
        return match ($this->month) {
            1 => 'January',
            2 => 'February',
            3 => 'March',
            4 => 'April',
            5 => 'May',
            6 => 'June',
            7 => 'July',
            8 => 'August',
            9 => 'September',
            10 => 'October',
            11 => 'November',
            12 => 'December',
            default => 'Unknown',
        };
    }

    /**
     * Get the formatted date string.
     */
    public function getFormattedDateAttribute(): string
    {
        return $this->month_name . ' ' . $this->year;
    }

    /**
     * Scope a query to filter by year.
     */
    public function scopeByYear($query, int $year)
    {
        return $query->where('year', $year);
    }

    /**
     * Scope a query to filter by month.
     */
    public function scopeByMonth($query, int $month)
    {
        return $query->where('month', $month);
    }

    /**
     * Scope a query to filter by year and month.
     */
    public function scopeByYearAndMonth($query, int $year, int $month)
    {
        return $query->where('year', $year)->where('month', $month);
    }
}
