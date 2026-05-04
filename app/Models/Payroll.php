<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payroll extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'position_id',
        'month',
        'year',
        'basic_salary',
        'allowance',
        'insurance',
        'status',
    ];

    protected $casts = [
        'month' => 'integer',
        'year' => 'integer',
        'basic_salary' => 'integer',
        'allowance' => 'integer',
        'insurance' => 'integer',
    ];

    protected $appends = [
        'total_take_home',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function getTotalTakeHomeAttribute(): int
    {
        return max(0, (int) $this->basic_salary + (int) $this->allowance - (int) $this->insurance);
    }
}
