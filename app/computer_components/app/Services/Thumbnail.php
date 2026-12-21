<?php

namespace App\Services;

use GdImage;

/** Small local copies of manufacturers' photos, in public/thumbs. */
class Thumbnail
{
    public const SIZE = 160; // twice the size on the page, for sharp screens

    private const MAX_PIXELS = 50_000_000;

    public static function path(string $image): string
    {
        return public_path('thumbs/'.sha1($image).'.webp');
    }

    /** Address of the small copy; null if it has not been made. */
    public static function url(string $image): ?string
    {
        return is_file(self::path($image)) ? asset('thumbs/'.basename(self::path($image))) : null;
    }

    /** Makes the small copy from the photo's contents. False if they are not a picture that can be read. */
    public static function make(string $image, string $contents): bool
    {
        $size = @getimagesizefromstring($contents);
        if (! $size || $size[0] * $size[1] > self::MAX_PIXELS) {
            return false;
        }
        $photo = @imagecreatefromstring($contents);
        if (! $photo instanceof GdImage) {
            return false;
        }
        [$width, $height] = [imagesx($photo), imagesy($photo)];
        $scale = min(1, self::SIZE / max($width, $height));
        [$newWidth, $newHeight] = [max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale))];
        $small = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($small, false);
        imagesavealpha($small, true);
        imagecopyresampled($small, $photo, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        $path = self::path($image);
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }

        // written aside and renamed, so that a stopped run leaves no half of a file
        return imagewebp($small, "$path.part", 82) && rename("$path.part", $path);
    }
}
