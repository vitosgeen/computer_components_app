<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Motherboard extends Model
{
    /** @use HasFactory<\Database\Factories\MotherboardFactory> */
    use HasFactory;

    use HasPhoto;

    /** Boards offered in the builder: with a CPU socket, from manufacturers whose lists are complete. */
    public function scopePickable(Builder $query): void
    {
        $query->whereNotNull('motherboards.socket')
            ->whereNotIn('motherboards.manufacturer_id', Manufacturer::hidden()->select('id'));
    }

    public static function getAttributeMap(): array
    {
        return [
            'socket' => 'Socket',
            'chipset' => 'Chipset',
            'form_factor' => 'Form Factor',
            'category' => 'Category',
            'manufacturer' => 'Manufacturer',
        ];
    }

    public static function validateAttributeByKey(string $key)
    {
        $validKeys = array_keys(self::getAttributeMap());

        return in_array($key, $validKeys);
    }

    public static function validateAttributeByValue(string $value)
    {
        $validValues = array_values(self::getAttributeMap());

        return in_array($value, $validValues);
    }

    public function extractAttributeValue(string $field): mixed
    {
        // check if the field exists in the model's attributes
        if (array_key_exists($field, $this->getAttributes())) {
            return $this->$field;
        }

        // check if the field is a valid attribute key
        switch ($field) {
            case 'socket':
            case 'chipset':
            case 'form_factor':
            case 'category':
            case 'manufacturer':
                return $this->$field;

            default:
                return null;
        }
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
