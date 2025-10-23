<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Consignee extends Model
{
    use HasFactory;

    protected $fillable = [
        'company',
        'address',
        'city',
        'phone',
        'email',
        'pic',
        'title_pic',
    ];

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
