<?php

namespace App\Services\Parser;

/** Finds graphics cards whose page shows the specifications of another card: the name says "RTX 4080", the specifications "RX 6800". */
class ChipName
{
    /** Columns that come from the specifications of the page. */
    public const SPECS = ['gpu', 'memory_gb', 'memory_type', 'bus', 'length_mm', 'width_mm', 'thickness_mm', 'radiator_mm', 'slots', 'tdp_w', 'psu_w', 'power_connectors'];

    /** False too if one of them does not tell the chip. */
    public static function contradicts(?string $name, ?string $gpu): bool
    {
        [$named, $stated] = [self::number($name), self::number($gpu)];

        return $named !== null && $stated !== null && $named !== $stated;
    }

    /** "ROG-STRIX-RX6600XT-O8G" => "6600 XT", "GeForce RTX™ 4070 Ti SUPER 16G" => "4070 TI SUPER" */
    private static function number(?string $text): ?string
    {
        $text = str_replace(['™', '®'], ' ', mb_strtoupper((string) $text));
        // "XTREME" is not "XT"; ASUS writes "1660S" for "1660 SUPER"
        if (! preg_match('/(?:RTX|GTX|GT|RX|R[579]X?|RADEON)[ _-]*(\d{3,4})(?:[ _-]*(TI[ _-]*SUPER|TIS|TI|SUPER|S|XTX|XT|GRE)(?![A-Z]))?/', $text, $found)) {
            return null;
        }

        $suffix = preg_replace('/[ _-]/', '', $found[2] ?? '');

        return trim("$found[1] ".(['TISUPER' => 'TI SUPER', 'TIS' => 'TI SUPER', 'S' => 'SUPER'][$suffix] ?? $suffix));
    }
}
