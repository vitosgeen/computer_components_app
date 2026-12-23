<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A computer case; "case" itself is a reserved word. */
class PcCase extends Model
{
    use HasPage;

    private const OPEN = 'Test Bench';

    protected $guarded = ['id'];

    protected $casts = ['max_gpu_mm' => 'float', 'max_cooler_mm' => 'float', 'max_psu_mm' => 'float'];

    /** Cases that are shown: those that state the longest graphics card, and open benches, which have no limit. */
    public function scopePickable(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query->whereNotNull('pc_cases.max_gpu_mm')->orWhere('pc_cases.case_type', self::OPEN))
            ->whereNotIn('pc_cases.manufacturer_id', Manufacturer::hidden()->select('id'));
    }

    /** Whether nothing around the parts limits their size. */
    public function isOpen(): bool
    {
        return $this->case_type === self::OPEN;
    }
}
