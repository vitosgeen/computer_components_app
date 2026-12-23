<?php

namespace Tests\Feature\Builder;

use App\Models\Cooler;
use App\Models\Cpu;
use App\Models\Manufacturer;
use App\Models\Memory;
use App\Models\Motherboard;
use App\Models\PcCase;
use App\Models\SavedBuild;
use App\Models\StorageDevice;
use App\Services\Builder\Build;
use App\Services\Builder\Fit;
use App\Services\Builder\PartPage;
use App\Services\Builder\PartsCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CoolersTest extends TestCase
{
    use RefreshDatabase;

    private int $maker;

    private Cpu $cpu;

    protected function setUp(): void
    {
        parent::setUp();
        config(['themes.frontend' => 'computer_components']);
        $this->maker = Manufacturer::forceCreate(['name' => 'MSI'])->id;
        $this->cpu = $this->cpu('Ryzen', 'AM5');
    }

    public function test_sockets(): void
    {
        $fits = fn (?string $socket, ?string $listed) => Fit::socketFits($socket, new Cooler(['sockets' => $listed]));
        $this->assertSame('fits', $fits('AM5', 'LGA1700, AM5, AM4'));
        $this->assertSame('mismatch', $fits('LGA1851', 'LGA1200, AM4'));
        $this->assertSame('mismatch', $fits('AM3', 'LGA1200, AM4'));
        $this->assertSame('unknown', $fits('LGA1851', 'LGA1700, AM4')); // the same holes, but not stated
        $this->assertSame('unknown', $fits('LGA1700', 'AM5, AM4, TR4')); // an old page without Intel
        $this->assertSame(['unknown', 'unknown'], [$fits(null, 'AM5'), $fits('AM5', null)]);
        $this->assertSame('mismatch', $fits('LGA3647', 'LGA1700, AM5'));
    }

    public function test_the_motherboard_tells_the_socket_only_without_a_processor(): void
    {
        $board = $this->board('Board', 'LGA1200');
        $cooler = $this->cooler('Cooler');
        $this->assertSame('mismatch', (new Build(board: $board, cooler: $cooler))->status('cooler'));
        $build = new Build(cpu: $this->cpu, board: $board, cooler: $cooler);
        $this->assertSame('fits', $build->status('cooler'));
        $this->assertCount(1, $build->conflicts()); // the processor and the motherboard, not the cooler
        $this->assertSame('mismatch', (new Build(cpu: new Cpu(['name' => 'No socket']), board: $board, cooler: $cooler))->status('cooler'));
        $this->assertSame('unknown', (new Build(cpu: new Cpu(['name' => 'No socket']), cooler: $cooler))->status('cooler'));
    }

    public function test_the_size_in_a_case(): void
    {
        $radiator = fn (?int $size, ?string $radiators, array $more = []) => (new Build(cooler: new Cooler(['cooler_type' => 'liquid', 'radiator_mm' => $size]),
            case: new PcCase($more + ['radiators' => $radiators])))->status('case');
        $this->assertSame('fits', $radiator(360, 'front 360, rear 120'));
        $this->assertSame('fits', $radiator(240, 'front 360'));
        $this->assertSame('fits', $radiator(280, 'top 280, rear 120'));
        $this->assertSame('mismatch', $radiator(360, 'front 280, top 240'));
        $this->assertSame('mismatch', $radiator(120, 'none'));
        $this->assertSame('unknown', $radiator(280, 'front 360')); // wider fans
        $this->assertSame('unknown', $radiator(240, 'top 280'));
        $this->assertSame(['unknown', 'unknown'], [$radiator(null, 'front 360'), $radiator(240, null)]);
        $this->assertSame('fits', $radiator(420, null, ['case_type' => 'Test Bench']));

        $air = fn (?float $height, ?float $limit) => (new Build(cooler: new Cooler(['cooler_type' => 'air', 'height_mm' => $height]), case: new PcCase(['max_cooler_mm' => $limit])))->status('cooler');
        $this->assertSame(['fits', 'mismatch', 'unknown', 'unknown'], [$air(160, 160), $air(160.5, 160), $air(null, 160), $air(160, null)]);
        $this->assertSame('unknown', (new Build(cooler: new Cooler, case: new PcCase(['radiators' => 'front 360'])))->status('cooler'));
    }

    public function test_the_step_offers_what_fits(): void
    {
        $good = $this->cooler('Good');
        $this->cooler('Old', ['sockets' => 'LGA1200, AM3']);
        $this->cooler('Silent', ['sockets' => null, 'cooler_type' => null, 'radiator_mm' => null]);
        $this->cooler('Big', ['radiator_mm' => 420]);
        $case = $this->case('Case', ['radiators' => 'front 360', 'max_radiator_mm' => 360]);
        $this->builder(['step' => 'cooler'])->assertSee('Choose a cooler')->assertSee('Optional: some processors come with a cooler')->assertSee('4 results')->assertSee('360 mm radiator');
        $query = ['cpu' => $this->cpu->id, 'case' => $case->id, 'step' => 'cooler'];
        $this->builder($query)->assertSee('Coolers that go with the Ryzen and MSI Case.')->assertSee('1 result<', false)->assertSee("cooler=$good->id", false)->assertSee('Show also 3 that do not fit');
        $this->builder($query + ['all' => 1])->assertSee('4 results')->assertSee('Another socket')->assertSee('Too large')->assertSee('The cooler does not state the sockets it is for.')
            ->assertSee('The radiator is 420 mm, the case takes up to 360 mm at the front.');

        $this->case('Small case', ['radiators' => 'rear 120', 'max_radiator_mm' => 120]);
        $this->builder(['cooler' => $good->id, 'step' => 'case'])->assertSee('Cases that go with the MSI Good.')->assertDontSee('Small case');
    }

    public function test_the_cooler_limits_processors_and_boards(): void
    {
        $intel = $this->cpu('Core', 'LGA1200');
        foreach ([[$this->board('Amd board', 'AM5'), $this->cpu], [$this->board('Intel board', 'LGA1200'), $intel]] as [$board, $cpu]) {
            $board->cpus()->attach($cpu);
        }
        $cooler = $this->cooler('Cooler');
        $this->builder(['cooler' => $cooler->id, 'step' => 'cpu'])->assertSee('>Ryzen<', false)->assertDontSee('>Core<', false)->assertSee('MSI Cooler does not fit are left out');
        $this->builder(['cooler' => $cooler->id, 'step' => 'board'])->assertSee('Amd board')->assertDontSee('Intel board')->assertSee('MSI Cooler does not fit are left out');
        // what is chosen already tells the socket, and the build warns
        $this->builder(['cooler' => $cooler->id, 'cpu' => $intel->id, 'step' => 'board'])->assertSee('Intel board')->assertSee('These parts do not go together')
            ->assertSee('The processor has socket LGA1200, the cooler is for LGA1700 / AM5 / AM4.');
    }

    public function test_the_step_comes_after_the_drive_and_a_build_with_a_cooler_is_saved(): void
    {
        $board = $this->board('Board', 'AM5');
        $board->cpus()->attach($this->cpu);
        $build = ['cpu' => $this->cpu->id, 'board' => $board->id,
            'memory' => Memory::create(['key' => 'm', 'vendor' => 'V', 'part_number' => 'M', 'type' => 'DDR5', 'modules' => 2])->id,
            'storage' => StorageDevice::create(['key' => 's', 'vendor' => 'V', 'model' => 'S', 'type' => 'SATA SSD'])->id];
        $cooler = $this->cooler('Cooler');
        $this->builder($build + ['step' => 'cooler'])->assertSee('Continue without a cooler')->assertSee("cooler=$cooler->id&amp;step=gpu", false);
        $this->builder($build + ['cooler' => $cooler->id])->assertSee('Your build is ready')->assertSee('Liquid, 360 mm radiator')->assertSee('The cooler is for socket AM5.');
        $this->post(route('builds.store'), $build + ['cooler' => $cooler->id, 'title' => 'With a cooler']);
        $this->get(SavedBuild::sole()->url())->assertOk()->assertSee('MSI Cooler');
    }

    public function test_lists_and_pages(): void
    {
        foreach ([1, 2, 3] as $i) {
            $this->cooler("Liquid $i", ['noise_db' => 30 + $i]);
            $this->cooler("Tower $i", ['cooler_type' => 'air', 'radiator_mm' => null, 'height_mm' => 150 + $i, 'sockets' => 'LGA1200, AM5']);
        }
        $silent = $this->cooler('Silent', ['sockets' => null, 'cooler_type' => null, 'radiator_mm' => null]);
        $this->cpu('Core', 'LGA1200');
        $this->get('/coolers')->assertOk()->assertSee('<h1>Coolers</h1>', false)->assertSee('7 processor coolers')->assertSee('151 mm tall')->assertSee('>Liquid</option>', false)
            ->assertSee('href="'.url('/coolers/360mm').'"', false)->assertDontSee('>AM4</option>', false); // no such processor here
        $this->get('/coolers/360mm')->assertOk()->assertSee('<h1>360 mm coolers</h1>', false)->assertSee('3 processor coolers with a 360 mm radiator')->assertDontSee('Tower');
        $this->get('/coolers/air')->assertOk()->assertSee('<h1>Air coolers</h1>', false)->assertDontSee('Liquid 1');
        $this->get('/coolers/am5')->assertOk()->assertSee('6 processor coolers for the AM5 socket');
        $this->get('/coolers/lga1200')->assertOk()->assertSee('Tower 1')->assertDontSee('Liquid 1');
        $this->get('/coolers?socket=AM5')->assertRedirect('/coolers/am5');
        $this->get('/coolers/999mm')->assertNotFound();
        foreach (array_keys(PartsCatalog::SORTS['cooler']) as $sort) {
            $this->get("/coolers?sort=$sort")->assertOk()->assertSee('aria-sort="ascending"', false);
        }

        $liquid = Cooler::firstWhere('name', 'Liquid 1');
        $this->get(PartPage::url($liquid))->assertOk()->assertSee('<h1>MSI Liquid 1</h1>', false)->assertSee('Up to 31 dB')->assertSee('Other 360 mm coolers')
            ->assertSee('Liquid 2')->assertDontSee('Tower')->assertSee('Start a build with it');
        $this->get(PartPage::url(Cooler::firstWhere('name', 'Tower 1')))->assertOk()->assertSee('Other air coolers')->assertSee('152 mm tall')->assertDontSee('Liquid 1');
        $this->get(PartPage::url($silent))->assertOk()->assertDontSee('Other air coolers');
        $odd = $this->cooler('Odd liquid', ['radiator_mm' => null]);
        $this->get(PartPage::url($odd))->assertOk()->assertSee('Other liquid coolers')->assertDontSee('Other air coolers');

        // a socket whose name cannot be a part of the address has no section
        $this->cpu('Old', '775');
        Cooler::where('cooler_type', 'air')->update(['sockets' => 'LGA1200, AM5, 775']);
        $this->get('/coolers')->assertOk()->assertSee('>775</option>', false)->assertDontSee('/coolers/775"', false);
        $this->get('/sitemap.xml')->assertSee(url('/coolers/360mm'))->assertSee(PartPage::url($liquid));
    }

    private function builder(array $query): TestResponse
    {
        return $this->get(route('builder', $query))->assertOk();
    }

    private function cpu(string $name, string $socket): Cpu
    {
        return Cpu::create(['key' => $name, 'brand' => 'B', 'model' => $name, 'name' => $name, 'socket' => $socket]);
    }

    private function board(string $title, string $socket): Motherboard
    {
        return Motherboard::forceCreate(['manufacturer_id' => $this->maker, 'title' => $title, 'link' => "https://x.test/$title", 'socket' => $socket, 'memory_type' => 'DDR5']);
    }

    private function cooler(string $name, array $more = []): Cooler
    {
        return Cooler::create($more + ['manufacturer_id' => $this->maker, 'name' => $name, 'link' => "https://x.test/c/$name", 'cooler_type' => 'liquid',
            'sockets' => 'LGA1700, AM5, AM4', 'radiator_mm' => 360, 'fans' => 3]);
    }

    private function case(string $name, array $more = []): PcCase
    {
        return PcCase::create($more + ['manufacturer_id' => $this->maker, 'name' => $name, 'link' => "https://x.test/k/$name", 'max_gpu_mm' => 330]);
    }
}
