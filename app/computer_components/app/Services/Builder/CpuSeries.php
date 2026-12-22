<?php

namespace App\Services\Builder;

use App\Models\Cpu;

/**
 * The processors a memory list was made with. Manufacturers name them in a note in their own words:
 * "Memory by 9XXX, Memory by 8XXXG" (MSI), "Ryzen 9000-series CPU" (GIGABYTE), "KBX, SKX" (EVGA).
 * Both the words of the notes and the processors are brought to common series, by socket.
 */
class CpuSeries
{
    /** Words of a note => series they mean. The first pattern that matches counts. */
    private const WORDS = [
        'AM4' => [
            '/RX-5X00G/i' => ['5000G'], '/RX-5XXX/i' => ['5000'], '/RX-4X00G/i' => ['4000'],
            '/RX-3X00G/i' => ['3000G'], '/RX-3X00/i' => ['3000'], '/RX-2X00G/i' => ['2000G'], '/RX-2X00/i' => ['2000'],
            '/RX-1X00/i' => ['1000'],
        ],
        'AM5' => [
            '/9000 G-series|9XXXG/i' => ['9000G'], '/\b9(XXX|000)/i' => ['9000'], '/\b8(XXX|000)/i' => ['8000'], '/\b7(XXX|000)/i' => ['7000'],
            '/Raphael/i' => ['7000'], '/\bGNR\b/i' => ['9000'],
        ],
        'STR5' => ['/\b9000/' => ['9000'], '/\b7000/' => ['7000']],
        'LGA1151' => ['~I5/I7/I9~i' => ['i5 and up'], '~I3/other~i' => ['other']],
        'LGA1200' => ['/11th Gen/i' => ['11'], '/10th Gen|OTHER CPU/i' => ['10']],
        'LGA1700' => [
            '/12(th)? Gen non-K/i' => ['12'], '/12(th)? Gen K/i' => ['12K'], '/13(th)? Gen non-K/i' => ['13'], '/13(th)? Gen K/i' => ['13K'],
            '/14(th)? Gen non-K/i' => ['14'], '/14(th)? Gen K/i' => ['14K'],
        ],
        'LGA1851' => [
            '/non-K/i' => ['200'], '/Plus/i' => ['200K Plus'], '~K/KF|200S (Boost|XMP)~i' => ['200K'], '/Core Ultra 200/i' => ['200', '200K'],
        ],
        'LGA2066' => ['/CASCADELAKE/i' => ['Cascade Lake'], '/SKYLAKE|SKX/i' => ['Skylake'], '/KABYLAKE|KBX/i' => ['Kaby Lake']],
    ];

    /** Names of processors => series. Those that match nothing (Athlon, Xeon, EPYC) are not told apart. */
    private const NAMES = [
        'AM4' => [
            '/Ryzen.* 5\d{3}G/i' => '5000G', '/Ryzen.* 5\d{3}/i' => '5000', '/Ryzen.* 4\d{3}/i' => '4000', '/Ryzen.* 3\d{3}G/i' => '3000G',
            '/Ryzen.* 3\d{3}/i' => '3000', '/Ryzen.* 2\d{3}G/i' => '2000G', '/Ryzen.* 2\d{3}/i' => '2000', '/Ryzen.* 1\d{3}/i' => '1000',
        ],
        'AM5' => ['/Ryzen.* 9\d{3}G/i' => '9000G', '/Ryzen.* 9\d{3}/i' => '9000', '/Ryzen.* 8\d{3}/i' => '8000', '/Ryzen.* 7\d{3}/i' => '7000'],
        'STR5' => ['/ 9\d{3}/' => '9000', '/ 7\d{3}/' => '7000'],
        'LGA1151' => ['/i[579]-/i' => 'i5 and up', '/i3-|Pentium|Celeron/i' => 'other'],
        'LGA1200' => ['/i\d-11/i' => '11', '/i\d-10|Pentium|Celeron/i' => '10'],
        'LGA1700' => [
            '/i\d-12\d{3}K/i' => '12K', '/i\d-12|G7400|G6900/i' => '12', '/i\d-13\d{3}K/i' => '13K', '/i\d-13/i' => '13',
            '/i\d-14\d{3}K/i' => '14K', '/i\d-14/i' => '14',
        ],
        'LGA1851' => ['/-2\d{2}K.* Plus/i' => '200K Plus', '/-2\d{2}K/i' => '200K', '/-2\d{2}/' => '200'],
        'LGA2066' => ['/i9-10/i' => 'Cascade Lake', '/i[57]-7[67]40X/i' => 'Kaby Lake', '/i[79]-[79]/i' => 'Skylake'],
    ];

    /** Whether the list with this note was made with processors like this one; null if the note or the processor does not tell. */
    public static function covers(?string $note, Cpu $cpu): ?bool
    {
        $series = self::first(self::NAMES[$cpu->socket] ?? [], $cpu->name);
        if ($series === null || trim((string) $note) === '') {
            return null;
        }
        $unclear = false;
        foreach (explode(',', $note) as $words) {
            $named = self::first(self::WORDS[$cpu->socket] ?? [], $words);
            if ($named !== null && in_array($series, $named, true)) {
                return true;
            }
            $unclear = $unclear || $named === null;
        }

        return $unclear ? null : false;
    }

    private static function first(array $patterns, string $text): mixed
    {
        foreach ($patterns as $pattern => $value) {
            if (preg_match($pattern, $text)) {
                return $value;
            }
        }

        return null;
    }
}
