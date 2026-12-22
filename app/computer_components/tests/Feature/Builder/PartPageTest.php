<?php

namespace Tests\Feature\Builder;

use App\Models\Cpu;
use App\Models\Manufacturer;
use App\Models\Memory;
use App\Models\Motherboard;
use App\Models\StorageDevice;
use App\Services\Builder\PartPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartPageTest extends TestCase
{
    use RefreshDatabase;

    private Motherboard $board;

    private Cpu $cpu;

    private Memory $memory;

    private StorageDevice $drive;

    protected function setUp(): void
    {
        parent::setUp();
        config(['themes.frontend' => 'computer_components']);
        $this->board = $this->board('ASUS', 'PRIME B650', 'AM5');
        $this->cpu = Cpu::create(['key' => 'c', 'brand' => 'AMD', 'model' => '9600X', 'name' => 'Ryzen 5 9600X', 'socket' => 'AM5', 'l2' => '6MB', 'l3' => '6MB']);
        $this->memory = Memory::create(['key' => 'm', 'vendor' => 'Kingston', 'part_number' => 'KF560', 'size' => '2x16GB', 'modules' => 2,
            'module_gb' => 16, 'total_gb' => 32, 'type' => 'DDR5', 'speed' => '6000', 'voltage' => '1.35v', 'chip' => 'N/A']);
        $this->drive = StorageDevice::create(['key' => 's', 'vendor' => 'Samsung', 'model' => '990 PRO', 'type' => 'M.2 SSD', 'size' => '1TB']);
        $this->board->cpus()->attach($this->cpu, ['bios' => '0412']);
        $this->board->memories()->attach($this->memory, ['run_speed' => '5600']);
        $this->board->storageDevices()->attach($this->drive);
        $this->artisan('app:count-boards');
    }

    public function test_a_board_shows_what_it_was_tested_with(): void
    {
        $this->get(PartPage::url($this->board))->assertOk()->assertSee('<h1>ASUS PRIME B650</h1>', false)
            ->assertSeeInOrder(['Ryzen 5 9600X', '0412', 'KF560', '5600', '990 PRO'])
            ->assertSee('href="'.e(PartPage::url($this->memory)).'"', false);
        $this->get(PartPage::url($this->board('MSI', 'Bare', 'AM5')))->assertOk()->assertSee('We have no such list from MSI');
    }

    public function test_other_parts_show_their_boards(): void
    {
        foreach ([$this->cpu, $this->memory, $this->drive] as $part) {
            $this->get(PartPage::url($part))->assertOk()->assertSee(PartPage::name($part))->assertSee('PRIME B650')->assertSee('Start a build with it');
        }
        $this->get(PartPage::url($this->memory))->assertSee('32 GB (2 × 16 GB)')->assertSee('1.35 V')->assertDontSee('N/A');
        $this->get(PartPage::url($this->cpu))->assertSee('L2 cache')->assertDontSee('L3 cache');
        $this->board->memories()->detach();
        $this->artisan('app:count-boards');
        $this->get(PartPage::url($this->memory))->assertOk()->assertSee('No motherboard in the builder');
    }

    public function test_the_build_is_kept(): void
    {
        $this->get(PartPage::url($this->board, ['cpu' => $this->cpu->id]))->assertSee('Add to your build')
            ->assertSee('href="'.e(route('builder', ['cpu' => $this->cpu->id, 'board' => $this->board->id])).'"', false)
            ->assertSee('<link rel="canonical" href="'.PartPage::url($this->board).'">', false);
        $this->get(PartPage::url($this->cpu, ['cpu' => $this->cpu->id]))->assertSee('Back to your build');
        $other = Cpu::create(['key' => 'o', 'brand' => 'AMD', 'model' => 'X', 'name' => 'Ryzen X', 'socket' => 'AM5']);
        $this->get(PartPage::url($other, ['cpu' => $this->cpu->id]))->assertSee('Put it in your build instead');
        $this->get(PartPage::url($this->board, ['cpu' => $this->cpu->id]))->assertDontSee('See all');
        $this->get(route('builder', ['cpu' => $this->cpu->id]))->assertSee(e(PartPage::url($this->board, ['cpu' => $this->cpu->id])), false);
    }

    public function test_addresses(): void
    {
        $this->assertStringEndsWith("/motherboards/{$this->board->id}-asus-prime-b650", PartPage::url($this->board));
        $this->get("/motherboards/{$this->board->id}-old-name?cpu={$this->cpu->id}")->assertStatus(301)->assertRedirect(PartPage::url($this->board, ['cpu' => $this->cpu->id]));
        $this->get('/processors')->assertRedirect(route('builder', ['step' => 'cpu']));
        foreach (['/motherboards/999999', '/motherboards/abc', '/things/1', '/motherboards/'.$this->board('ASROCK', 'Hidden', 'AM5')->id] as $address) {
            $this->get($address)->assertNotFound();
        }
        $this->get(PartPage::url($this->board).'?cpu[]=1&page=7')->assertOk()->assertSee('KF560');
    }

    private function board(string $maker, string $title, string $socket): Motherboard
    {
        $manufacturer = Manufacturer::firstWhere('name', $maker) ?? Manufacturer::forceCreate(['name' => $maker]);

        return Motherboard::forceCreate(['manufacturer_id' => $manufacturer->id, 'title' => $title, 'socket' => $socket, 'memory_type' => 'DDR5', 'memory_slots' => 4]);
    }
}
