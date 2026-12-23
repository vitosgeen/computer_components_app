<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GraphicsCard extends Model
{
    use HasPhoto;

    protected $guarded = ['id'];

    protected $casts = ['memory_gb' => 'float', 'length_mm' => 'float', 'width_mm' => 'float', 'thickness_mm' => 'float',
        'radiator_mm' => 'float', 'slots' => 'float'];

    /** Cards that are shown: those whose specifications are known. */
    public function scopePickable(Builder $query): void
    {
        $query->whereNotNull('graphics_cards.gpu')
            ->whereNotIn('graphics_cards.manufacturer_id', Manufacturer::hidden()->select('id'));
    }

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
