<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Cpu extends Model
{
    protected $guarded = ['id'];

    /** Some lists of manufacturers write "Core I5-14600K". */
    protected function name(): Attribute
    {
        return Attribute::get(fn (?string $name) => $name === null ? null : preg_replace('/\bI([3579])-/', 'i$1-', $name));
    }

    /** Motherboards this CPU is validated on. */
    public function motherboards(): BelongsToMany
    {
        return $this->belongsToMany(Motherboard::class)->withPivot('stepping', 'bios', 'note');
    }
}
