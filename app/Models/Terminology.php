<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Terminology extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'name',
        'description',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the searchable text for this terminology.
     */
    public function getSearchableTextAttribute(): string
    {
        return $this->name . ' ' . $this->description;
    }
}
