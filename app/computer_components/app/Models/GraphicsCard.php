<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GraphicsCard extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['memory_gb' => 'float', 'length_mm' => 'float', 'width_mm' => 'float', 'thickness_mm' => 'float',
        'radiator_mm' => 'float', 'slots' => 'float'];

    public function manufacturer(): BelongsTo
    {
        return $this->belongsTo(Manufacturer::class);
    }
}
