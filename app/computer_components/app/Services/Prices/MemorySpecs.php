<?php

namespace App\Services\Prices;

use App\Models\Memory;

/** Memory of the same maker, type, size of a module and speed: what to look for when nobody sells exactly the tested one. */
class MemorySpecs
{
    private const SPEEDS = '1333|1600|1866|2133|2400|2666|2800|2933|3000|3200|3333|3466|3600|3733|3800|4000|4133|4266|4400|4600|4800|5000|5133|5200|5333|5600|6000|6200|6400|6600|6800|7000|7200|7400|7600|7800|8000|8200|8400|8600|8800|9000|9200|9600';

    // as Kingston writes them: KF580 is 8000, KF426 is 2666
    private const KINGSTON_SPEEDS = ['13' => 1333, '16' => 1600, '18' => 1866, '21' => 2133, '26' => 2666, '29' => 2933,
        '33' => 3333, '34' => 3466, '37' => 3733, '41' => 4133, '42' => 4266, '51' => 5133, '53' => 5333];

    // boards for registered memory only, which others do not take and sellers do not always tell
    private const REGISTERED = ['C621', 'C422', 'C606', 'TRX50', 'W790', 'WRX80', 'WRX90'];

    // memory of other kinds
    private const OTHER_KINDS = '/\b(c?so-?\s?dimm|(204|260|262)[-\s]?pin|laptop|notebook|macbook|impact|ecc|rdimm|lrdimm|cu-?dimm|camm2?|registered|reg|server|workstation|t-?create master|renegade pro|zeta|rdram|gddr\d\w?)\b/i';

    // the same by the part number: Kingston, Corsair, G.Skill, Crucial, Team, ADATA
    private const OTHER_NUMBERS = '/^((KF|HX|KVR|KCP)\d+([SRE]|CU)|KSM|CMS[AOX]|F\d-\d+[SR]\d|CT\w+(S[45]|CU5)$|CT\w*SF[DRS]|CTCM|AX5CU)/';

    private const SIZES = '2|4|8|16|24|32|48|64|128';

    // makers under several names
    private const SAME_MAKERS = ['teamgroup' => 'team', 'adataxpg' => 'adata', 'hyper' => 'hyperx', 'galaxy' => 'galax', 'sk' => 'hynix'];

    private function __construct(public readonly string $type, public readonly int $gb, public readonly int $speed, public readonly ?int $modules, private readonly string $maker = '') {}

    /** The one word by which the maker is known in titles. */
    public static function maker(string $maker): string
    {
        return self::SAME_MAKERS[$maker] ?? $maker;
    }

    /** Null when something is not known or the memory is of a kind that is easily mixed up. */
    public static function of(Memory $memory): ?self
    {
        $number = strtoupper((string) $memory->part_number);
        $speed = self::speedIn($number) ?? (int) $memory->speed;
        $maker = self::maker(strtok(preg_replace('/[^a-z0-9 ]/', '', strtolower((string) $memory->vendor)), ' ') ?: '');
        if (! preg_match('/^DDR\d$/i', (string) $memory->type) || (int) $memory->module_gb < 1 || $maker === ''
            || ! in_array((string) $speed, explode('|', self::SPEEDS), true) || self::isOtherKind($number)) {
            return null;
        }
        $chipsets = $memory->motherboards()->distinct()->pluck('chipset')->all();
        if ($chipsets && ! array_diff($chipsets, self::REGISTERED)) {
            return null;
        }

        return new self(strtoupper($memory->type), (int) $memory->module_gb, $speed,
            (int) $memory->modules > 1 ? (int) $memory->modules : (self::kitIn($number)[0] ?? null), $maker);
    }

    /** What a seller's title tells; null if it does not tell all or tells of something else. */
    public static function inTitle(string $title): ?self
    {
        $title = preg_replace(['/×/u', '/\b(non|on)[- ]?(die[- ])?ecc\b/i', '/\bryzen\s*(\d\s+)?\d{4}\b|\b\d{4}[- ]series\b/i'], ['x', '', ''], $title);
        if (self::isOtherKind($title) || ! preg_match_all('/\bddr\s?(\d)/i', $title, $types) || count(array_unique($types[1])) > 1) {
            return null;
        }
        preg_match_all('/(?<![\d.])('.self::SPEEDS.')(?=\s*(mhz|mt\/?s?)?\b)/i', $title, $speeds);
        $speeds = array_unique($speeds[1]);
        [$modules, $gb] = self::sizeIn($title) ?? [0, 0];
        if (count($speeds) !== 1 || $gb < 1) {
            return null;
        }

        return new self('DDR'.$types[1][0], $gb, (int) end($speeds), $modules);
    }

    public function words(): string
    {
        return strtolower("$this->maker $this->type $this->speed");
    }

    public function isMadeBy(string $title): bool
    {
        $names = match ($this->maker) {
            'team' => 'team|teamgroup',
            'adata' => 'adata|xpg',
            'galax' => 'galax|galaxy',
            default => implode('[^a-z0-9]?', str_split($this->maker)),
        };

        return preg_match("/(?<![a-z0-9])($names)(?![a-z0-9])/i", $title)
            && ! ($this->maker === 'predator' && preg_match('/kingston|hyper/i', $title)); // a series of Kingston's too
    }

    public function isLike(self $other): bool
    {
        return [$this->type, $this->gb, $this->speed] === [$other->type, $other->gb, $other->speed];
    }

    private static function isOtherKind(string $text): bool
    {
        return preg_match(self::OTHER_KINDS, $text)
            || preg_grep(self::OTHER_NUMBERS, preg_split('/[^A-Z0-9\/.-]+/', strtoupper($text))) !== [];
    }

    /** @return ?array{int, int} the number of modules and the size of one */
    private static function sizeIn(string $title): ?array
    {
        if (preg_match('/\b([1-8])\s*x\s*('.self::SIZES.')(\s*gb?)?\b/i', $title, $found)) { // 2x24GB
            return [(int) $found[1], (int) $found[2]];
        }
        if (preg_match('/\b('.self::SIZES.')\s*gb?\s*x\s*([1-8])\b/i', $title, $found)) { // 24GB x2
            return [(int) $found[2], (int) $found[1]];
        }
        foreach (preg_split('/[^A-Z0-9\/.-]+/', strtoupper($title)) as $word) {
            if ($kit = self::kitIn($word)) {
                return $kit;
            }
        }
        preg_match_all('/\b(\d{1,3})\s*gb\b/i', $title, $sizes);
        $sizes = array_unique($sizes[1]);

        // no module for desktops is larger than 64 GB; "48GB Kit" does not tell of how many modules
        return count($sizes) === 1 && end($sizes) <= 64 && ! preg_match('/\b(kit|k[248]|dual|quad|modules?|sticks|set|pair)\b/i', $title) ? [1, (int) end($sizes)] : null;
    }

    /** @return ?array{int, int} the modules of a kit and the size of one, as Kingston, Corsair, G.Skill and Team write them in the part number */
    private static function kitIn(string $number): ?array
    {
        [$modules, $total] = match (true) {
            (bool) preg_match('/^(?:KF|HX|KVR|KCP)\w+?K([248])[-\/](\d+)/', $number, $found) => [(int) $found[1], (int) $found[2]],
            (bool) preg_match('/^CM[A-Z](\d+)GX\dM([1248])/', $number, $found) => [(int) $found[2], (int) $found[1]],
            (bool) preg_match('/^F4-\d+C\d+([SDQ])-(\d+)G/', $number, $found) => [['S' => 1, 'D' => 2, 'Q' => 4][$found[1]], (int) $found[2]],
            (bool) preg_match('/^F5-\d+[A-Z]\d+[A-Z](\d+)GX([1248])/', $number, $found) => [(int) $found[2], $found[1] * $found[2]],
            (bool) preg_match('/^[A-Z]\w*?D[45](\d+)G\d{4}HC\w*?([DQ])C\d\d/', $number, $found) => [['D' => 2, 'Q' => 4][$found[2]], (int) $found[1]], // Team
            default => [0, 0],
        };

        return $modules > 0 && $total % $modules === 0 ? [$modules, intdiv($total, $modules)] : null;
    }

    /** The speed that the part number promises; the lists of board makers often have only the one without XMP. */
    private static function speedIn(string $number): ?int
    {
        if (preg_match('/^(?:KF|HX)\d(\d\d)/', $number, $found)) {
            return self::KINGSTON_SPEEDS[$found[1]] ?? $found[1] * 100;
        }
        if (preg_match('/^AX\dU('.self::SPEEDS.')/', $number, $found) || preg_match('/(?<!\d)('.self::SPEEDS.')(?!\d)/', $number, $found)) {
            return (int) $found[1];
        }

        return null;
    }
}
