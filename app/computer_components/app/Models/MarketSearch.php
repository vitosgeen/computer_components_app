<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MarketSearch extends Model
{
    /** @use HasFactory<\Database\Factories\MarketSearchFactory> */
    use HasFactory;

    public function source()
    {
        return $this->belongsTo(MarketSource::class);
    }

    public function results()
    {
        return $this->hasMany(MarketSearchResult::class, 'search_id');
    }

    public function item()
    {
        return $this->morphTo();
    }
}
