<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A part known by its page on the manufacturer's site: a graphics card, a power supply, a case or a cooler. */
trait HasPage
{
    use HasPhoto;

    /** The name without trademark signs and the soft hyphens that some names have. */
    protected function title(): Attribute
    {
        return Attribute::get(fn () => trim(preg_replace(['/[™®\x{AD}]/u', '/\s+/u'], ['', ' '], $this->name)));
    }

    public function manufacturer(): BelongsTo
    {
        return $this->belongsTo(Manufacturer::class);
    }
}
