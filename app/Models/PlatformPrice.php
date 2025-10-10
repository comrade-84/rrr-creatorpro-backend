<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformPrice extends Model
{
    protected $fillable = [
        'platform',
        'type',
        'price_per_unit',
        'is_active'
    ];

    protected $casts = [
        'price_per_unit' => 'decimal:2',
        'is_active' => 'boolean'
    ];
}
