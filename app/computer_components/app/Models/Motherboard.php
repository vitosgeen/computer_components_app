<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Motherboard extends Model
{
    use HasPhoto;

    /** Boards offered in the builder: with a CPU socket, from manufacturers whose lists are complete. */
    public function scopePickable(Builder $query): void
    {
        $query->whereNotNull('motherboards.socket')
            ->whereNotIn('motherboards.manufacturer_id', Manufacturer::hidden()->select('id'));
    }

    public function cpus(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Cpu::class)->withPivot('stepping', 'bios', 'note');
    }

    public function memories(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Memory::class)->withPivot('run_speed', 'dimm', 'note');
    }

    public function storageDevices(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(StorageDevice::class);
    }

    public function manufacturer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Manufacturer::class);
    }
}
