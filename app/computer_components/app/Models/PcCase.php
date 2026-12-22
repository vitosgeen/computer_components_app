<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A computer case; "case" itself is a reserved word. */
class PcCase extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['max_gpu_mm' => 'float', 'max_cooler_mm' => 'float', 'max_psu_mm' => 'float'];

    public function manufacturer(): BelongsTo
    {
        return $this->belongsTo(Manufacturer::class);
    }
}
