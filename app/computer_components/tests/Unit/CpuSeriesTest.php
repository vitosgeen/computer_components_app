<?php

namespace Tests\Unit;

use App\Models\Cpu;
use App\Services\Builder\CpuSeries;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CpuSeriesTest extends TestCase
{
    #[DataProvider('notes')]
    public function test_covers(string $socket, string $cpu, ?string $note, ?bool $expected): void
    {
        $this->assertSame($expected, CpuSeries::covers($note, (new Cpu)->forceFill(['socket' => $socket, 'name' => $cpu])));
    }

    public static function notes(): array
    {
        return [
            ['AM5', 'Ryzen 7 9800X3D', 'Memory by 9XXX, Memory by 8XXXG', true],
            ['AM5', 'Ryzen 7 9800X3D', 'Memory by 8XXXG, Memory by 7XXX', false],
            ['AM5', 'Ryzen 7 PRO 8700G', 'Ryzen 8000 G-series APU', true],
            ['AM5', 'Ryzen 5 9600X', 'Ryzen 9000 G-series APU', false],
            ['AM5', 'Ryzen 5 9600X', 'Ryzen 9000series CPU, Ryzen 8000series CPU', true],
            ['AM5', 'Ryzen 5 7600', 'Memory QVL (Raphael)', true],
            ['AM5', 'Ryzen 5 7600', 'Support in the first 4 digits of memory lot number after 2311', null],
            ['AM5', 'EPYC 4244P', 'Memory by 9XXX', null],
            ['AM5', 'Ryzen 5 7600', null, null],
            ['AM4', 'Ryzen 5 5600G', 'Memory By RX-5xxx', false],
            ['AM4', 'Ryzen 5 5600G', 'Memory by RX-5X00G/GE, Memory By RX-5xxx', true],
            ['AM4', 'Ryzen 5 5600X', 'Memory by RX-5X00G/GE', false],
            ['AM4', 'Ryzen 5 3600', 'Memory by RX-3X00G', false],
            ['AM4', 'AMD Ryzen 5 1600X', 'Memory by RX-2X00', false],
            ['AM4', 'AMD Ryzen 5 1600X', 'Memory by RX-1X00', true],
            ['LGA1700', 'Core I5-14600KF', 'Memory by 14 Gen non-K series', false],
            ['LGA1700', 'Core i5-13400F', 'Memory by 13th Gen non-K series', true],
            ['LGA1700', 'Core I9-14900KS', 'Memory by 14 Gen K series', true],
            ['LGA1851', 'Core Ultra 7-265KF', 'Intel Core Ultra 2XX K/KF Plus series', false],
            ['LGA1851', 'Core Ultra 5-250K PLUS', 'Intel Core Ultra 2XX K/KF Plus series', true],
            ['LGA1851', 'Core Ultra 5-225F', 'Core Ultra 200, Core Ultra 200 Plus', true],
            ['LGA1851', 'Core Ultra 5-225F', 'Intel 200S Boost', false],
            ['LGA1851', 'Core Ultra 5-225F', 'DDR QVL, 200S XMP QVL', null],
            ['LGA1200', 'Core i5-10400F', 'Memory By 11th Gen i5/i7/i9', false],
            ['LGA1200', 'Core I7-11700F', 'Memory By 11th Gen i5/i7/i9', true],
            ['LGA1151', 'Core i3-9100', 'Memory by I5/I7/I9', false],
            ['LGA2066', 'Core i7-7740X', 'KBX, SKX', true],
            ['LGA2066', 'Core I9-9980XE', 'Memory by CASCADELAKE-X', false],
        ];
    }
}
