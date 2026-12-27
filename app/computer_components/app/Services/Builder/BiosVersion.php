<?php

namespace App\Services\Builder;

/** The BIOS versions that motherboards' lists give for processors, compared within one board. */
class BiosVersion
{
    /** Any version will do. */
    public const ANY = '';

    /** Newer than all with a number. */
    public const BETA = '~';

    /** The earliest version that the list gives; null if it does not state any that can be compared. "all, 0245" are the versions for two steppings. */
    public static function earliest(?string $listed): ?string
    {
        $versions = [];
        foreach (preg_split('~[,/]~', preg_replace('~\bN/A\b~', '', strtoupper((string) $listed))) as $version) {
            $version = trim(preg_replace('/\bGO\b/', '', $version));
            // files of BIOSTAR, "B65AS115.BSS", have the month and the day but not the year
            if ($version !== '' && $version !== '-' && ! preg_match('/\.\w{3}$/', $version)) {
                $versions[] = match (true) {
                    $version === 'ALL' => self::ANY,
                    str_contains($version, 'LATEST') => self::BETA,
                    default => $version,
                };
            }
        }
        usort($versions, self::compare(...));

        return $versions[0] ?? null;
    }

    /** The earliest of all versions in the list of a board; null if it states none. */
    public static function first(iterable $listed): ?string
    {
        $versions = collect($listed)->map(self::earliest(...))->filter(fn (?string $version) => $version !== null)->unique()->all();
        usort($versions, self::compare(...));

        return $versions[0] ?? null;
    }

    /** Whether a processor with this version needs a later BIOS than the first one of the board; null if that is not known. */
    public static function isLater(?string $version, ?string $first): ?bool
    {
        return $version === null || $first === null ? null : $version === self::BETA || $version !== $first;
    }

    /** Below zero if the first one is earlier. */
    public static function compare(string $one, string $other): int
    {
        // MSI counts 7D75v19, 7D75v1A, 7D75vA0
        $msi = '/^\d[0-9A-Z]{3}V([0-9A-Z]+)$/';
        if (preg_match($msi, $one, $first) && preg_match($msi, $other, $second)) {
            return strcmp($first[1], $second[1]);
        }

        return match (true) {
            $one === $other => 0,
            $one === self::ANY, $other === self::BETA => -1,
            $other === self::ANY, $one === self::BETA => 1,
            default => strnatcmp($one, $other),
        };
    }
}
