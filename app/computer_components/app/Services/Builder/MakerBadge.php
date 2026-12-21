<?php

namespace App\Services\Builder;

/** The default mark of a manufacturer: a short name and a colour that are always the same for it. */
class MakerBadge
{
    private const COLOURS = [
        'amd' => '#b8441f', 'asrock' => '#3f6f3a', 'asus' => '#1d4f91', 'biostar' => '#a3262a', 'colorful' => '#7a3b9a',
        'evga' => '#4a5560', 'galax' => '#5a4bb0', 'gigabyte' => '#a84f00', 'intel' => '#0068b5', 'msi' => '#b5121b',
    ];

    private const SHORT_NAMES = ['biostar' => 'BIO', 'colorful' => 'CF', 'gigabyte' => 'GB'];

    /** Up to five letters: the name itself, initials of its words or its first letters. */
    public static function label(string $maker): string
    {
        $maker = trim($maker);
        if (isset(self::SHORT_NAMES[mb_strtolower($maker)])) {
            return self::SHORT_NAMES[mb_strtolower($maker)];
        }
        if (mb_strlen($maker) <= 5) {
            return mb_strtoupper($maker);
        }
        $words = preg_split('/[^\p{L}\p{N}]+/u', $maker, -1, PREG_SPLIT_NO_EMPTY) ?: [$maker];
        $short = count($words) > 1
            ? implode('', array_map(fn ($word) => mb_substr($word, 0, 1), array_slice($words, 0, 3)))
            : mb_substr($words[0], 0, 2);

        return mb_strtoupper($short);
    }

    public static function colour(string $maker): string
    {
        $maker = mb_strtolower(trim($maker));

        return self::COLOURS[$maker] ?? 'hsl('.(crc32($maker) % 360).' 45% 34%)';
    }
}
