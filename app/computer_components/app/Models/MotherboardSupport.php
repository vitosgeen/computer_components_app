<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MotherboardSupport extends Model
{
    /** @use HasFactory<\Database\Factories\MotherboardSupportFactory> */
    use HasFactory;

    protected $casts = [
        'data' => 'array',
    ];
}
