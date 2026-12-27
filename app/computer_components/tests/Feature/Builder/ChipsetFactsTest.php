<?php

namespace Tests\Feature\Builder;

use App\Models\Cpu;
use App\Models\Manufacturer;
use App\Models\Memory;
use App\Models\Motherboard;
use App\Services\Builder\BiosVersion;
use App\Services\Builder\CpuGenerations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChipsetFactsTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, int> */
    private array $cpus = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['themes.frontend' => 'computer_components']);
        foreach (['Ryzen 5 7600', 'Ryzen 5 7500X3D', 'Ryzen 5 8600G', 'Ryzen 5 9600X', 'Ryzen 7 9800X3D', 'EPYC 4244P'] as $name) {
            $this->cpus[$name] = Cpu::forceCreate(['key' => $name, 'brand' => 'AMD', 'name' => $name, 'model' => $name, 'socket' => 'AM5'])->id;
        }
    }

    public function test_the_processors_the_bios_and_the_memory_of_a_chipset(): void
    {
        $this->board('GIGABYTE', ['Ryzen 5 7600' => 'F2', 'Ryzen 5 7500X3D' => 'F31', 'Ryzen 5 9600X' => 'F10', 'Ryzen 7 9800X3D' => 'F30'], 'DDR5', 4, 256);
        $this->board('MSI', ['Ryzen 5 7600' => '7D75v19', 'Ryzen 5 9600X' => '7D75v19', 'Ryzen 7 9800X3D' => '7D75v1A'], 'DDR5', 4, 192);
        $this->board('ASUS', ['Ryzen 5 7600' => 'all', 'Ryzen 5 9600X' => 'ALL, 0245', 'Ryzen 7 9800X3D' => 'all', 'Ryzen 5 8600G' => 'all'], 'DDR5', 2, 96);
        $this->board('GALAX', ['Ryzen 5 7600' => null, 'Ryzen 5 9600X' => ''], 'DDR4', 2, null);
        $this->board('GALAX', [], null, null, null);
        $this->board('ASROCK', ['Ryzen 5 8600G' => '1.10'], 'DDR3', 8, 999); // hidden
        $page = $this->get('/motherboards/b650')->assertOk()
            ->assertSee('<title>B650 motherboards: supported processors, BIOS and memory | BuildYourPC</title>', false)
            ->assertSee('content="B650 motherboards support Ryzen 7000 and 9000 processors (socket AM5) and DDR5 or DDR4 memory. See when Ryzen 9000 needs a BIOS update."', false)
            ->assertSee('<link rel="canonical" href="'.url('/motherboards/b650').'">', false);
        $text = html_entity_decode(preg_replace('/\s+/', ' ', strip_tags($page->getContent())), ENT_QUOTES);
        foreach ([
            'Which processors does B650 support? Ryzen 7000 and 9000 These are for the AM5 socket. 4 boards have lists',
            'What memory do B650 boards take? DDR5 or DDR4 It depends on the board: DDR5 on 3 and DDR4 on 1.',
            'Memory slots: 4 on 2 boards, 2 on 2 boards. The most memory: 256 GB on 1 board, 192 GB on 1 board, 96 GB on 1 board.',
            'For Ryzen 9000, on 2 of 3 boards',
            '1 for every Ryzen 9000 processor listed, 1 for some of them.',
            'Ryzen 9000 4 of 4 1 1 1 Ryzen 8000 1 of 4 1 0 0 Ryzen 7000 4 of 4 2 1 0 ',
        ] as $part) {
            $this->assertStringContainsString($part, $text);
        }
        $this->get('/motherboards/b650?sort=name')->assertOk()->assertSee('Which processors does');
        $this->get('/motherboards/am5')->assertOk()->assertDontSee('Which processors does');
    }

    public function test_boards_that_need_no_update_or_state_no_bios(): void
    {
        $this->memory();
        foreach (range(1, 40) as $i) {
            $this->board('ASUS', ['Ryzen 5 7600' => 'all'], 'DDR5', 4, 256);
        }
        $this->get('/motherboards/b650')->assertOk()->assertSee('Not for Ryzen 7000')->assertSee('The 40 boards that state a BIOS version take')->assertDontSee('It depends on the board')
            ->assertSee('href="'.url('/memory/ddr5').'"', false);
        $this->get('/motherboards/b650?page=2')->assertOk()->assertDontSee('Not for Ryzen');
        Motherboard::query()->each(fn (Motherboard $board) => $board->cpus()->updateExistingPivot($this->cpus['Ryzen 5 7600'], ['bios' => null]));
        $this->get('/motherboards/b650')->assertOk()->assertSee('Which processors does')->assertDontSee('BIOS update?')->assertDontSee('needs a BIOS update')
            ->assertSee('<title>B650 motherboards: supported processors and memory | BuildYourPC</title>', false);
    }

    public function test_beta_versions_both_types_of_memory_and_many_sizes(): void
    {
        $this->memory();
        foreach ([64, 96, 128, 192, 256] as $size) {
            $this->board('MSI', ['Ryzen 5 7600' => null, 'Ryzen 5 9600X' => 'Latest Beta BIOS'], 'DDR4/DDR5', null, $size);
        }
        $text = preg_replace('/\s+/', ' ', strip_tags($this->get('/motherboards/b650')->assertOk()->assertSee('href="'.url('/memory/ddr5').'"', false)->getContent()));
        foreach (['DDR4 or DDR5 The most memory: 256 GB on 1 board, 192 GB on 1 board, 128 GB on 1 board, less on the others.',
            'For Ryzen 9000, on 5 of 5 boards', 'Ryzen 9000 5 of 5 0 0 5 Ryzen 7000 5 of 5 Not stated '] as $part) {
            $this->assertStringContainsString($part, $text);
        }
    }

    public function test_chipsets_with_processors_that_we_do_not_tell_apart(): void
    {
        foreach ([1, 2, 3] as $i) {
            $this->board('ASUS', ['EPYC 4244P' => 'all'], 'DDR5', 4, 256);
        }
        $this->get('/motherboards/b650')->assertOk()->assertDontSee('Which processors does')->assertSee('B650 motherboards: supported processors, memory and drives');
    }

    public function test_versions_of_the_bios(): void
    {
        foreach (['all' => '', 'ALL, all' => '', 'all, 0245' => '', '1203, 0803' => '0803', '1003/0902' => '0902', '3057 GO' => '3057', 'Latest Beta BIOS' => '~',
            '' => null, 'GO' => null, 'N/A' => null, '-' => null, 'F2, N/A' => 'F2', 'B65AS115.BSS' => null, 'FA2' => 'FA2'] as $listed => $earliest) {
            $this->assertSame($earliest, BiosVersion::earliest((string) $listed), (string) $listed);
        }
        $this->assertNull(BiosVersion::earliest(null));
        $this->assertSame(['F2', '', null], [BiosVersion::first(['F10', null, 'F2']), BiosVersion::first(['0245', 'all']), BiosVersion::first([null, ''])]);
        $this->assertSame([true, false, true, null, null], [BiosVersion::isLater('F10', 'F2'), BiosVersion::isLater('F2', 'F2'),
            BiosVersion::isLater(BiosVersion::BETA, BiosVersion::BETA), BiosVersion::isLater(null, 'F2'), BiosVersion::isLater('F2', null)]);
        foreach ([['F2', 'F10'], ['', '0245'], ['0803', '1203'], ['7D75v19', '7D75v1A'], ['7D75v1A', '7D75vA0'], ['7D75vA9', '7D75vAM'], ['F99', '~'], ['3.05', '3.10']] as [$early, $late]) {
            $this->assertLessThan(0, BiosVersion::compare(strtoupper($early), strtoupper($late)), "$early $late");
            $this->assertGreaterThan(0, BiosVersion::compare(strtoupper($late), strtoupper($early)), "$late $early");
        }
    }

    public function test_generations_of_processors(): void
    {
        foreach ([['AM4', 'Ryzen 5 5600GT', '5000G'], ['AM4', 'Ryzen 7 5800X3D', '5000'], ['AM4', 'AMD Ryzen 7 PRO 4750G', '4000'], ['LGA1700', 'Core I5-14600K', '14th'], ['LGA1700', 'Pentium G7400', null],
            ['LGA1851', 'Core Ultra 7-270K PLUS', '200 Plus'], ['LGA1851', 'Core Ultra 9-285K', '200'], ['STR5', 'Ryzen Threadripper Pro 9995WX', '9000'], ['LGA3647', 'Xeon Gold 6130', null]] as [$socket, $cpu, $generation]) {
            $this->assertSame($generation, CpuGenerations::find($socket, $cpu), $cpu);
        }
        $this->assertSame('12th and 13th Gen Core', CpuGenerations::name('LGA1700', '12th', '13th'));
    }

    private function board(string $maker, array $bios, ?string $memory, ?int $slots, ?int $limit): void
    {
        $number = Motherboard::count() + 1;
        $board = Motherboard::forceCreate(['manufacturer_id' => (Manufacturer::firstWhere('name', $maker) ?? Manufacturer::forceCreate(['name' => $maker]))->id, 'title' => "Board $number",
            'link' => "https://x.test/$number", 'socket' => 'AM5', 'chipset' => 'B650', 'memory_type' => $memory, 'memory_slots' => $slots, 'max_memory_gb' => $limit]);
        foreach ($bios as $cpu => $version) {
            $board->cpus()->attach($this->cpus[$cpu], ['bios' => $version]);
        }
    }

    private function memory(): void
    {
        foreach ([1, 2, 3] as $i) {
            Memory::forceCreate(['key' => "M$i", 'vendor' => 'V', 'part_number' => "P$i", 'size' => '16GB', 'type' => 'DDR5', 'boards_count' => 5]);
        }
    }
}
