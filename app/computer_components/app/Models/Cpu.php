<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Cpu extends Model
{
    protected $guarded = ['id'];

    /** Motherboards this CPU is validated on. */
    public function motherboards(): BelongsToMany
    {
        return $this->belongsToMany(Motherboard::class)->withPivot('stepping', 'bios', 'note');
    }
}
