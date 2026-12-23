<?php

namespace Tests\Feature\Builder;

use App\Models\Cpu;
use App\Models\Manufacturer;
use App\Models\Memory;
use App\Models\Motherboard;
use App\Models\StorageDevice;
use App\Services\Builder\Build;
use App\Services\Builder\MakerBadge;
use App\Services\Builder\PartsCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class BuilderTest extends TestCase
{
    use RefreshDatabase;

    private Cpu $am5;

    private Cpu $am4;

    private Motherboard $withLists;

    private Motherboard $withoutLists;

    private Memory $listedMemory;

    private Memory $otherMemory;

    private StorageDevice $listedDrive;

    private StorageDevice $sataDrive;

    protected function setUp(): void
    {
        parent::setUp();
        config(['themes.frontend' => 'computer_components']);
        $this->am5 = $this->cpu('Ryzen 7 9800X3D', 'AM5');
        $this->am4 = $this->cpu('Ryzen 5 5600X', 'AM4');
        $this->withLists = $this->board('ASUS', 'B650 Listed', 'AM5', 'DDR5');
        $this->withoutLists = $this->board('GIGABYTE', 'B550 Bare', 'AM4', 'DDR4');
        $this->listedMemory = $this->memory('LISTED-D5', 'DDR5', 2);
        $this->otherMemory = $this->memory('OTHER-D4', 'DDR4', 2);
        $this->listedDrive = $this->drive('LISTED-M2', 'M.2 SSD', 'PCIe Gen4x4');
        $this->sataDrive = $this->drive('PLAIN-SATA', 'SSD', 'SATA 6G');
        $this->withLists->cpus()->attach($this->am5, ['bios' => 'F31']);
        $this->withLists->memories()->attach($this->listedMemory, ['run_speed' => '6000']);
        $this->withLists->storageDevices()->attach($this->listedDrive);
        $this->withoutLists->cpus()->attach($this->am4);
    }

    public function test_it_goes_from_the_cpu_to_the_boards_that_list_it(): void
    {
        $this->builder()->assertOk()->assertSee('Ryzen 7 9800X3D')->assertSee('Ryzen 5 5600X');
        $this->builder(['cpu' => $this->am5->id])->assertOk()
            ->assertSee('Choose a motherboard')->assertSee('B650 Listed')->assertSee('F31')->assertDontSee('B550 Bare');
        $this->builder(['board' => $this->withoutLists->id])->assertSee('Ryzen 5 5600X')->assertDontSee('Ryzen 7 9800X3D');
    }

    public function test_memory_and_drives_come_from_the_boards_lists(): void
    {
        $build = ['cpu' => $this->am5->id, 'board' => $this->withLists->id];
        $this->builder($build)->assertSee('Choose memory')->assertSee('LISTED-D5')->assertDontSee('OTHER-D4');
        $this->builder($build + ['step' => 'storage'])->assertSee('LISTED-M2')->assertDontSee('PLAIN-SATA');
    }

    public function test_a_board_without_lists_gets_unconfirmed_parts_that_fit_its_type(): void
    {
        $this->memory('FOUR-D4', 'DDR4', 8);
        $build = ['cpu' => $this->am4->id, 'board' => $this->withoutLists->id];
        $this->builder($build)->assertSee('not confirmed for this one')
            ->assertSee('OTHER-D4')->assertDontSee('LISTED-D5')->assertDontSee('FOUR-D4');
        $this->builder($build + ['step' => 'storage'])->assertSee('PLAIN-SATA')->assertDontSee('LISTED-M2');
    }

    public function test_a_build_can_start_with_memory_or_a_drive(): void
    {
        $this->artisan('app:count-boards');
        // only parts from the lists are offered, and the next step is a board for them
        $this->builder(['step' => 'memory'])->assertOk()->assertSee('LISTED-D5')->assertDontSee('OTHER-D4')->assertSee('data-label="Boards">1<', false);
        $this->builder(['step' => 'storage'])->assertOk()->assertSee('LISTED-M2')->assertDontSee('PLAIN-SATA');
        foreach ([['memory' => $this->listedMemory->id], ['storage' => $this->listedDrive->id]] as $build) {
            $this->builder($build)->assertSee('Choose a motherboard')->assertSee('B650 Listed')->assertDontSee('B550 Bare');
            $this->builder($build + ['step' => 'cpu'])->assertSee('Ryzen 7 9800X3D')->assertDontSee('Ryzen 5 5600X');
            $this->builder($build + ['cpu' => $this->am5->id])->assertSee('B650 Listed')->assertSee('F31');
        }
        $this->builder(['step' => 'memory', 'cpu' => $this->am5->id])->assertSee('LISTED-D5');
        $this->builder(['step' => 'memory', 'cpu' => $this->am4->id])->assertSee('Nothing matches');
        $this->builder(['step' => 'memory', 'storage' => $this->listedDrive->id])->assertSee('LISTED-D5');
    }

    public function test_boards_not_tested_with_the_memory_can_be_shown(): void
    {
        $this->artisan('app:count-boards');
        $this->board('MSI', 'B850 Untested', 'AM5', 'DDR5');
        $this->board('MSI', 'One slot', 'AM5', 'DDR5')->forceFill(['memory_slots' => 1])->save();
        $build = ['memory' => $this->listedMemory->id];
        $this->builder($build)->assertSee('Show also 1 board that')->assertDontSee('B850 Untested');
        $this->builder($build + ['step' => 'board', 'all' => 1])->assertSeeInOrder(['B650 Listed', 'Tested with your memory', 'B850 Untested', 'Not tested with your memory'])
            ->assertDontSee('B550 Bare')->assertDontSee('One slot');
        // an untested board keeps its own processor list
        $bare = $this->board('MSI', 'B850 With CPUs', 'AM5', 'DDR5');
        $bare->cpus()->attach($this->am5);
        $this->builder($build + ['board' => $bare->id])->assertSee('Choose a processor')->assertSee('Ryzen 7 9800X3D');
        // parts that do not go together
        $this->builder($build + ['cpu' => $this->am4->id])->assertSee('No motherboard was tested with the Ryzen 5 5600X and Vendor LISTED-D5 together');
        // memory from an old link that no board lists
        $this->builder(['memory' => $this->otherMemory->id])->assertSee('Nothing matches')->assertSee('Show also 1 board that');
        $this->builder(['memory' => $this->otherMemory->id, 'step' => 'cpu'])->assertSee('Ryzen 5 5600X');
    }

    public function test_statuses(): void
    {
        $build = fn ($board, $memory, $cpu) => new Build($cpu, $board, $memory, $this->listedDrive);
        $good = $build($this->withLists, $this->listedMemory, $this->am5);
        $this->assertSame(['listed', 'listed', 'listed'], array_map($good->status(...), ['cpu', 'memory', 'storage']));
        $bad = $build($this->withLists, $this->otherMemory, $this->am4);
        $this->assertSame(['mismatch', 'mismatch'], array_map($bad->status(...), ['cpu', 'memory']));
        $bare = $build($this->withoutLists, $this->otherMemory, $this->am4);
        $this->assertSame(['no-list', 'no-list'], array_map($bare->status(...), ['memory', 'storage']));
        $unlisted = $build($this->withLists, $this->memory('NEW-D5', 'DDR5', 2), $this->cpu('Ryzen 9 New', 'AM5'));
        $this->assertSame(['unlisted', 'unlisted'], array_map($unlisted->status(...), ['cpu', 'memory']));
    }

    public function test_a_board_without_a_cpu_list_gets_cpus_of_boards_with_its_chipset(): void
    {
        $this->withLists->forceFill(['chipset' => 'B650'])->save();
        $bare = $this->board('GALAX', 'B650 Bare', 'AM5', 'DDR5');
        $bare->forceFill(['chipset' => 'B650'])->save();
        $this->builder(['board' => $bare->id])->assertSee('Ryzen 7 9800X3D')->assertDontSee('Ryzen 5 5600X')
            ->assertSee('no processor list from GALAX');
        $status = fn (Cpu $cpu) => (new Build($cpu, $bare))->status('cpu');
        $this->assertSame(['no-list', 'mismatch'], [$status($this->am5), $status($this->am4)]);

        // a chipset we do not know: the socket decides, and a board without a link gets none
        $bare->forceFill(['chipset' => null, 'link' => null])->save();
        $this->builder(['board' => $bare->id])->assertSee('Ryzen 7 9800X3D')->assertSee('other AM5 boards')->assertDontSee('href=""', false);
    }

    public function test_memory_is_offered_by_the_chosen_cpu_series(): void
    {
        $this->withLists->memories()->attach($this->memory('ONLY-9000', 'DDR5', 2), ['note' => 'Memory by 9XXX']);
        $this->withLists->memories()->attach($this->memory('ONLY-7000', 'DDR5', 2), ['note' => 'Memory by 8XXXG, Memory by 7XXX']);
        $build = ['cpu' => $this->am5->id, 'board' => $this->withLists->id, 'step' => 'memory'];

        $this->builder($build)->assertSee('ONLY-9000')->assertSee('LISTED-D5')->assertDontSee('ONLY-7000')
            ->assertSee('Show also 1 tested only with other processors');
        $this->builder($build + ['all' => 1])->assertSee('ONLY-7000')->assertSee('Tested with other processors')->assertDontSee('Clear');
        $this->builder($build + ['all' => 1, 'q' => 'nothing'])->assertSee('step=memory&amp;all=1">Clear', false);
        $this->builder(['board' => $this->withLists->id, 'step' => 'memory'])->assertSee('ONLY-7000')->assertDontSee('other processors');

        $status = fn (string $part) => (new Build($this->am5, $this->withLists, Memory::firstWhere('key', $part)))->status('memory');
        $this->assertSame(['listed', 'other-cpu', 'listed'], array_map($status, ['ONLY-9000', 'ONLY-7000', 'LISTED-D5']));
    }

    public function test_a_list_made_only_with_other_cpus_is_shown_whole(): void
    {
        $this->withoutLists->memories()->attach($this->otherMemory, ['note' => 'Memory by RX-3X00']);
        $this->builder(['cpu' => $this->am4->id, 'board' => $this->withoutLists->id])
            ->assertSee('OTHER-D4')->assertSee('only with processors of other series')->assertDontSee('Show also');
    }

    public function test_a_complete_build_opens_its_summary(): void
    {
        $this->builder(['cpu' => $this->am5->id, 'board' => $this->withLists->id, 'memory' => $this->listedMemory->id, 'storage' => $this->listedDrive->id])
            ->assertOk()->assertSee('Your build is ready')->assertSee('Tested on this board')->assertDontSee('Does not fit');
    }

    public function test_hidden_manufacturers_and_boards_without_a_socket_are_not_offered(): void
    {
        $hidden = $this->board('ASROCK', 'Hidden board', 'AM5', 'DDR5');
        $hidden->cpus()->attach($this->am5);
        $this->board('ASUS', 'Soldered board', null, 'DDR4');
        $this->builder(['step' => 'board'])->assertSee('B650 Listed')->assertDontSee('Hidden board')->assertDontSee('Soldered board');
        $this->builder(['board' => $hidden->id])->assertDontSee('Hidden board');
        $this->get('/')->assertOk()->assertSee('ASUS')->assertDontSee('ASROCK');
    }

    public function test_search_and_filters(): void
    {
        $this->builder(['q' => 'ryzen-9800'])->assertSee('Ryzen 7 9800X3D')->assertDontSee('Ryzen 5 5600X');
        $this->builder(['q' => '%'])->assertSee('Nothing matches');
        $this->builder(['socket' => 'AM4'])->assertSee('Ryzen 5 5600X')->assertDontSee('Ryzen 7 9800X3D');
        $this->builder(['step' => 'board', 'maker' => $this->withLists->manufacturer_id])->assertSee('B650 Listed')->assertDontSee('B550 Bare');
    }

    public function test_a_filter_narrows_the_next_ones(): void
    {
        foreach (['LGA1700', 'LGA1851'] as $socket) {
            $intel = $this->cpu("Core $socket", $socket);
            $intel->update(['brand' => 'Intel']);
            $this->withLists->cpus()->attach($intel);
        }
        $option = fn (string $value) => '<option value="'.$value.'"';

        $this->builder(['step' => 'cpu'])->assertSee($option('AM5'), false)->assertSee($option('LGA1700'), false);
        $this->builder(['step' => 'cpu', 'brand' => 'Intel'])->assertSee($option('LGA1700'), false)->assertDontSee($option('AM5'), false)
            ->assertSee($option('AMD'), false);
        // the socket left from AMD does not empty the Intel list
        $this->builder(['step' => 'cpu', 'brand' => 'Intel', 'socket' => 'AM5'])->assertSee('Core LGA1700')->assertSee('Core LGA1851')
            ->assertDontSee('Ryzen');
        $this->board('ASUS', 'Z790 Other', 'LGA1700', 'DDR5');
        $this->builder(['step' => 'board', 'maker' => $this->withLists->manufacturer_id])
            ->assertSee($option('LGA1700'), false)->assertDontSee($option('AM4'), false);
    }

    public function test_tables_are_sorted_by_value(): void
    {
        foreach (['Slow' => ['900Mhz', '65W/45W', 4], 'Fast' => ['4.2GHz', '125W', 16], 'Middle' => ['2500Mhz', '45-65W', 8], 'Unknown' => [null, null, null]] as $name => [$frequency, $tdp, $cores]) {
            $cpu = $this->cpu("Sorted $name", 'LGA1700');
            $cpu->update(['frequency' => $frequency, 'tdp' => $tdp, 'cores' => $cores]);
            $this->withLists->cpus()->attach($cpu);
        }
        $cpus = fn (string $sort) => $this->builder(['step' => 'cpu', 'socket' => 'LGA1700', 'sort' => $sort])->assertOk();
        $cpus('-clock')->assertSeeInOrder(['Sorted Fast', 'Sorted Middle', 'Sorted Slow', 'Sorted Unknown'])->assertSee('aria-sort="descending"', false)
            ->assertSee('socket=LGA1700', false);
        $cpus('clock')->assertSeeInOrder(['Sorted Slow', 'Sorted Middle', 'Sorted Fast', 'Sorted Unknown']);
        $cpus('power')->assertSeeInOrder(['Sorted Middle', 'Sorted Slow', 'Sorted Fast', 'Sorted Unknown']);
        $cpus('-cores')->assertSeeInOrder(['Sorted Fast', 'Sorted Middle', 'Sorted Slow', 'Sorted Unknown']);
        foreach (['id;drop', '--clock', '-'] as $wrong) {
            $cpus($wrong)->assertDontSee('aria-sort', false);
        }

        foreach (['BIG' => '2TB', 'SMALL' => '960GB', 'TINY' => '128G'] as $name => $size) {
            $this->drive("DRIVE-$name", 'SATA SSD', 'SATA 6G')->update(['size' => $size]);
        }
        $this->builder(['board' => $this->withoutLists->id, 'step' => 'storage', 'sort' => '-size'])
            ->assertSeeInOrder(['DRIVE-BIG', 'DRIVE-SMALL', 'DRIVE-TINY', 'PLAIN-SATA']);
    }

    public function test_every_sorting_works_in_every_table(): void
    {
        $this->artisan('app:count-boards');
        foreach (['memory', 'storage'] as $step) {
            $this->builder(['step' => $step, 'sort' => '-boards'])->assertOk()->assertSee('aria-sort', false);
        }
        foreach (array_intersect_key(PartsCatalog::SORTS, array_flip(Build::REQUIRED)) as $step => $sorts) {
            foreach (array_keys($sorts) as $name) {
                foreach ([$this->withLists, $this->withoutLists] as $board) {
                    foreach ([$name, "-$name"] as $sort) {
                        $page = $this->builder(['step' => $step, 'cpu' => $this->am5->id, 'board' => $board->id, 'sort' => $sort])->assertOk();
                        if ($name !== 'boards' || $step === 'cpu') { // the column is there only when the build starts with the part
                            $page->assertSee('aria-sort', false);
                        }
                    }
                }
            }
        }
    }

    public function test_thumbnails(): void
    {
        $thumbnail = fn (?string $image) => (new Motherboard)->forceFill(['image' => $image])->thumbnail();
        $this->assertNull($thumbnail(null));
        $this->assertNull($thumbnail('https://www.colorfulgroup.com/a.png'));
        $this->assertSame('https://dlcdnwebimgs.asus.com/gain/X/w185/h185', $thumbnail('https://dlcdnwebimgs.asus.com/gain/X/'));
        $this->assertNull($thumbnail('https://storage-asset.msi.com/not-made-yet.webp'));
    }

    public function test_manufacturers_have_default_marks(): void
    {
        $this->assertSame(['MSI', 'ASUS', 'GB', 'GS', 'KF', 'KI', '致态'],
            array_map(MakerBadge::label(...), ['MSI', 'asus', 'GIGABYTE', 'G.SKILL', 'Kingston FURY', 'Kingston', '致态']));
        $this->assertSame(MakerBadge::colour('Lexar'), MakerBadge::colour('LEXAR'));
        $this->builder(['cpu' => $this->am5->id, 'board' => $this->withLists->id])->assertSee('class="tile"', false);
    }

    public function test_odd_input_is_harmless(): void
    {
        $this->get('/builder?cpu[]=1&q[]=x&step=nothing&page=-5&board=999999&socket[a]=b')->assertOk()->assertSee('Choose a processor');
    }

    private function builder(array $query = []): TestResponse
    {
        return $this->get(route('builder', $query));
    }

    private function cpu(string $name, string $socket): Cpu
    {
        return Cpu::create(['key' => $name, 'brand' => 'AMD', 'model' => $name, 'name' => $name, 'socket' => $socket]);
    }

    private function board(string $maker, string $title, ?string $socket, string $memoryType): Motherboard
    {
        $manufacturer = Manufacturer::firstWhere('name', $maker) ?? Manufacturer::forceCreate(['name' => $maker]);

        return Motherboard::forceCreate(['manufacturer_id' => $manufacturer->id, 'title' => $title, 'link' => "https://x.test/$title",
            'socket' => $socket, 'memory_type' => $memoryType, 'memory_slots' => 4]);
    }

    private function memory(string $part, string $type, int $modules): Memory
    {
        return Memory::create(['key' => $part, 'vendor' => 'Vendor', 'part_number' => $part, 'size' => "{$modules}x16GB",
            'modules' => $modules, 'module_gb' => 16, 'total_gb' => 16 * $modules, 'type' => $type, 'speed' => '3200']);
    }

    private function drive(string $model, string $type, string $interface): StorageDevice
    {
        return StorageDevice::create(['key' => $model, 'vendor' => 'Vendor', 'model' => $model, 'type' => $type, 'interface' => $interface]);
    }
}
