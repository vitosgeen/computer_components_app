<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Memory extends Model
{
    protected $guarded = ['id'];

    /** Motherboards this memory is validated on. */
    public function motherboards(): BelongsToMany
    {
        return $this->belongsToMany(Motherboard::class)->withPivot('run_speed', 'dimm', 'note');
    }
}
