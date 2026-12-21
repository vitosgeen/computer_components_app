<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class StorageDevice extends Model
{
    protected $guarded = ['id'];

    /** Motherboards this device is validated on. */
    public function motherboards(): BelongsToMany
    {
        return $this->belongsToMany(Motherboard::class);
    }
}
