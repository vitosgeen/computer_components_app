<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MarketSource extends Model
{
    /** @use HasFactory<\Database\Factories\MarketSourceFactory> */
    use HasFactory;

    public function searches()
    {
        return $this->hasMany(MarketSearch::class, 'source_id');
    }
}
