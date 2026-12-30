<?php

namespace App\Services\Prices;

use App\Models\PcCase;

/** Cases of any maker that take about the same parts, by the sizes that their makers state. */
class SimilarCases
{
    private const LIMITS = ['max_gpu_mm', 'max_cooler_mm', 'max_psu_mm'];

    // of a limit: a little less room is enough for most parts, and the page tells the limits of each
    private const LEAST = 0.9;

    private const LARGEST_VOLUME = 1.4;

    private const USUAL_RADIATOR = 360;

    /** @return list<int> */
    public static function to(PcCase $case): array
    {
        if (! $case->motherboards || $case->isOpen() || ! $case->max_gpu_mm || ! $case->max_cooler_mm || ! $case->max_psu_mm || $case->max_radiator_mm === null) {
            return [];
        }

        return PcCase::pickable()->whereKeyNot($case->id)->get()
            ->filter(fn (PcCase $other) => ! $other->isOpen() && self::isLike($case, $other))->modelKeys();
    }

    /** "Up to 330 mm cards, 160 mm coolers, 360 mm radiators"; null if the maker does not state them. */
    public static function limits(PcCase $case): ?string
    {
        $limits = array_filter([
            $case->max_gpu_mm ? "$case->max_gpu_mm mm cards" : null,
            $case->max_cooler_mm ? "$case->max_cooler_mm mm coolers" : null,
            $case->max_radiator_mm ? "$case->max_radiator_mm mm radiators" : null,
        ]);

        return $limits ? 'Up to '.implode(', ', $limits) : null;
    }

    private static function isLike(PcCase $case, PcCase $other): bool
    {
        if (self::largestBoard($case) !== self::largestBoard($other)
            || ($other->psu_form_factor && array_diff(self::list($case->psu_form_factor ?: 'ATX'), self::list($other->psu_form_factor)))) {
            return false;
        }
        foreach (self::LIMITS as $limit) {
            if ($case->$limit * self::LEAST > $other->$limit) {
                return false;
            }
        }
        [$volume, $otherVolume] = [self::volume($case), self::volume($other)];

        return (int) $other->max_radiator_mm >= min((int) $case->max_radiator_mm, self::USUAL_RADIATOR)
            && (! $volume || ($otherVolume && $otherVolume <= $volume * self::LARGEST_VOLUME));
    }

    private static function largestBoard(PcCase $case): string
    {
        return self::list($case->motherboards)[0] ?? '';
    }

    /** @return list<string> */
    private static function list(?string $names): array
    {
        return array_values(array_filter(explode(', ', (string) $names)));
    }

    /** 0 if the size is not stated */
    private static function volume(PcCase $case): float
    {
        return array_product(array_map('floatval', explode(' x ', (string) $case->size_mm)));
    }
}
