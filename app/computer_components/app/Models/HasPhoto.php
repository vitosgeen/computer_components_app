<?php

namespace App\Models;

use App\Services\Thumbnail;

/** Photos of a part whose `image` is the address of the photo on the manufacturer's site. */
trait HasPhoto
{
    /**
     * A small photo for lists: the site's own small version, or our copy made by app:make-thumbnails.
     * Never the original, which can be 3 MB; null if there is no small one.
     */
    public function thumbnail(): ?string
    {
        return match ($this->imageHost()) {
            null, 'www.colorfulgroup.com' => null,
            'dlcdnwebimgs.asus.com' => rtrim($this->image, '/').'/w185/h185',
            'static.gigabyte.com' => $this->gigabytePhoto(200),
            default => Thumbnail::url($this->image),
        };
    }

    /** A photo for the part's own page: one there, so the original will do where the site has no smaller one. */
    public function photo(): ?string
    {
        return match ($this->imageHost()) {
            null, 'www.colorfulgroup.com' => null,
            'dlcdnwebimgs.asus.com' => rtrim($this->image, '/').'/w480/h480',
            'static.gigabyte.com' => $this->gigabytePhoto(500),
            default => $this->image,
        };
    }

    /** Colorful does not let other sites use its photos, ASUS and GIGABYTE give small versions themselves. */
    public function needsLocalThumbnail(): bool
    {
        return ! in_array($this->imageHost(), [null, 'www.colorfulgroup.com', 'dlcdnwebimgs.asus.com', 'static.gigabyte.com'], true);
    }

    /** The address may already ask for a size: ".../Product/44907/png/1000". */
    private function gigabytePhoto(int $size): string
    {
        return preg_replace('~/(png|webp)/\d+$~', '', rtrim($this->image, '/'))."/webp/$size";
    }

    private function imageHost(): ?string
    {
        return parse_url((string) $this->image, PHP_URL_HOST) ?: null;
    }
}
