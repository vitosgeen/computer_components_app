<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PowerSupply extends Model
{
    use HasPage;

    protected $guarded = ['id'];

    protected $casts = ['length_mm' => 'float'];

    /** Power supplies that are shown: those whose power is known. */
    public function scopePickable(Builder $query): void
    {
        $query->whereNotNull('power_supplies.watts')
            ->whereNotIn('power_supplies.manufacturer_id', Manufacturer::hidden()->select('id'));
    }
}
