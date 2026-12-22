<?php

namespace App\Models;

use App\Services\Thumbnail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Motherboard extends Model
{
    /** @use HasFactory<\Database\Factories\MotherboardFactory> */
    use HasFactory;

    /** Boards offered in the builder: with a CPU socket, from manufacturers whose lists are complete. */
    public function scopePickable(Builder $query): void
    {
        $query->whereNotNull('motherboards.socket')
            ->whereNotIn('motherboards.manufacturer_id', Manufacturer::hidden()->select('id'));
    }

    /**
     * A small photo for lists: the site's own small version, or our copy made by app:make-thumbnails.
     * Never the original, which can be 3 MB; null if there is no small one.
     */
    public function thumbnail(): ?string
    {
        return match ($this->imageHost()) {
            null, 'www.colorfulgroup.com' => null,
            'dlcdnwebimgs.asus.com' => rtrim($this->image, '/').'/w185/h185',
            'static.gigabyte.com' => rtrim($this->image, '/').'/webp/200',
            default => Thumbnail::url($this->image),
        };
    }

    /** A photo for the board's own page: one there, so the original will do where the site has no smaller one. */
    public function photo(): ?string
    {
        return match ($this->imageHost()) {
            null, 'www.colorfulgroup.com' => null,
            'dlcdnwebimgs.asus.com' => rtrim($this->image, '/').'/w480/h480',
            'static.gigabyte.com' => rtrim($this->image, '/').'/webp/500',
            default => $this->image,
        };
    }

    /** Colorful does not let other sites use its photos, ASUS and GIGABYTE give small versions themselves. */
    public function needsLocalThumbnail(): bool
    {
        return ! in_array($this->imageHost(), [null, 'www.colorfulgroup.com', 'dlcdnwebimgs.asus.com', 'static.gigabyte.com'], true);
    }

    private function imageHost(): ?string
    {
        return parse_url((string) $this->image, PHP_URL_HOST) ?: null;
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
