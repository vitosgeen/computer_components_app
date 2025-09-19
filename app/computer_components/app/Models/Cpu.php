<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cpu extends Model
{  
    protected $table = 'cpus';

    protected $fillable = [
        'custom_name',
        'cpu_no',
        'core',
        'frequency',
        'processor',
        'socket', // newly added field
        'wattage',
        'data',
    ];

    protected $casts = [
        'data' => 'array',
    ];

    public function motherboards()
    {
        return $this->belongsToMany(Motherboard::class, 'cpu_motherboard');
    }
}
