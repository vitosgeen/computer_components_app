<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A processor cooler: liquid, with a radiator, or air. */
class Cooler extends Model
{
    use HasPage;

    protected $guarded = ['id'];

    protected $casts = ['height_mm' => 'float', 'noise_db' => 'float'];

    /** Coolers that are shown, also those without specifications: the builder says that they are not confirmed. */
    public function scopePickable(Builder $query): void
    {
        $query->whereNotIn('coolers.manufacturer_id', Manufacturer::hidden()->select('id'));
    }
}
