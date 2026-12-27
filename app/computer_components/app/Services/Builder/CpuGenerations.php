<?php

namespace App\Services\Builder;

/** The generations of processors as people call them: "Ryzen 9000", "14th Gen Core". */
class CpuGenerations
{
    /** Socket => [how to call them, pattern of the names => generation, the oldest first]. "G" have other chips than the rest of their series, so boards support them separately. */
    private const SOCKETS = [
        'AM4' => ['Ryzen %s', ['/Ryzen.* 1\d{3}/i' => '1000', '/Ryzen.* 2\d{3}G/i' => '2000G', '/Ryzen.* 2\d{3}/i' => '2000', '/Ryzen.* 3\d{3}G/i' => '3000G',
            '/Ryzen.* 3\d{3}/i' => '3000', '/Ryzen.* 4\d{3}/i' => '4000', '/Ryzen.* 5\d{3}G/i' => '5000G', '/Ryzen.* 5\d{3}/i' => '5000']],
        'AM5' => ['Ryzen %s', ['/Ryzen.* 7\d{3}/i' => '7000', '/Ryzen.* 8\d{3}/i' => '8000', '/Ryzen.* 9\d{3}/i' => '9000']],
        'TR4' => ['Threadripper %s', ['/ 1\d{3}/' => '1000', '/ 2\d{3}/' => '2000']],
        'STRX4' => ['Threadripper %s', ['/ 3\d{3}/' => '3000']],
        'SWRX8' => ['Threadripper Pro %s', ['/ 3\d{3}/' => '3000', '/ 5\d{3}/' => '5000']],
        'STR5' => ['Threadripper %s', ['/ 7\d{3}/' => '7000', '/ 9\d{3}/' => '9000']],
        'LGA1155' => ['%s Gen Core', ['/i\d-2\d{3}/i' => '2nd', '/i\d-3\d{3}/i' => '3rd']],
        'LGA1150' => ['%s Gen Core', ['/i\d-4\d{3}/i' => '4th', '/i\d-5\d{3}/i' => '5th']],
        'LGA1151' => ['%s Gen Core', ['/i\d-6\d{3}/i' => '6th', '/i\d-7\d{3}/i' => '7th', '/i\d-8\d{3}/i' => '8th', '/i\d-9\d{3}/i' => '9th']],
        'LGA1200' => ['%s Gen Core', ['/i\d-10\d{3}/i' => '10th', '/i\d-11\d{3}/i' => '11th']],
        'LGA1700' => ['%s Gen Core', ['/i\d-12\d{3}/i' => '12th', '/i\d-13\d{3}/i' => '13th', '/i\d-14\d{3}/i' => '14th']],
        'LGA1851' => ['Core Ultra %s', ['/-2\d{2}\w* Plus/i' => '200 Plus', '/-2\d{2}/' => '200']],
    ];

    /** @return list<string> the newest last */
    public static function of(string $socket): array
    {
        $generations = array_values(self::SOCKETS[$socket][1] ?? []);

        return $socket === 'LGA1851' ? array_reverse($generations) : $generations;
    }

    public static function find(string $socket, string $cpu): ?string
    {
        foreach (self::SOCKETS[$socket][1] ?? [] as $pattern => $generation) {
            if (preg_match($pattern, $cpu)) {
                return $generation;
            }
        }

        return null;
    }

    /** "Ryzen 7000, 8000 and 9000" */
    public static function name(string $socket, string ...$generations): string
    {
        return sprintf(self::SOCKETS[$socket][0], collect($generations)->join(', ', ' and '));
    }
}
