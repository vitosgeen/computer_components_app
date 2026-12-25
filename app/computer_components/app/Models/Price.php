<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/** A shop's price of a part. */
class Price extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['price' => 'decimal:2', 'in_stock' => 'boolean', 'checked_at' => 'datetime'];

    /** Prices that the shop still allows to keep. */
    public function scopeCurrent(Builder $query): void
    {
        $query->where(function (Builder $query) {
            $query->whereRaw('1 = 0');
            foreach (Arr::only(config('shops'), 'bestbuy') as $shop => $settings) { // eBay is not in this table
                $query->orWhere(fn (Builder $query) => $query->where('shop', $shop)
                    ->where('checked_at', '>', now()->subHours($settings['keep_hours'])));
            }
        });
    }
}
