<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Manufacturer extends Model
{
    /** @use HasFactory<\Database\Factories\ManufacturerFactory> */
    use HasFactory;

    public function motherboards(): HasMany
    {
        return $this->hasMany(Motherboard::class);
    }

    public function scopeHidden(Builder $query): void
    {
        $query->whereIn('name', config('builder.hidden_manufacturers'));
    }

    public function scopeShown(Builder $query): void
    {
        $query->whereNotIn('name', config('builder.hidden_manufacturers'));
    }
}
