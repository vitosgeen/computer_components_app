<?php

namespace Tests\Feature\Builder;

use App\Models\Cpu;
use App\Models\GraphicsCard;
use App\Models\Manufacturer;
use App\Models\Memory;
use App\Models\Motherboard;
use App\Models\PcCase;
use App\Models\PowerSupply;
use App\Models\StorageDevice;
use App\Services\Builder\Build;
use App\Services\Builder\Fit;
use App\Services\Builder\PartPage;
use App\Services\Builder\PartsCatalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** A graphics card, a power supply and a case in the builder. */
class OptionalPartsTest extends TestCase
{
    use RefreshDatabase;

    private int $maker;

    /** @var array<string, int> the four required parts */
    private array $base;

    protected function setUp(): void
    {
        parent::setUp();
        config(['themes.frontend' => 'computer_components']);
        $this->maker = Manufacturer::forceCreate(['name' => 'MSI'])->id;
        $cpu = Cpu::create(['key' => 'c', 'brand' => 'AMD', 'model' => 'Ryzen', 'name' => 'Ryzen', 'socket' => 'AM5']);
        $board = $this->board('Big board', 'ATX');
        $board->cpus()->attach($cpu);
        $memory = Memory::create(['key' => 'm', 'vendor' => 'V', 'part_number' => 'M', 'type' => 'DDR5', 'modules' => 2]);
        $drive = StorageDevice::create(['key' => 's', 'vendor' => 'V', 'model' => 'S', 'type' => 'SATA SSD']);
        $this->base = ['cpu' => $cpu->id, 'board' => $board->id, 'memory' => $memory->id, 'storage' => $drive->id];
    }

    #[DataProvider('cards')]
    public function test_a_card_and_a_power_supply(string $status, ?string $needs, array $supply = [], ?int $watts = 750): void
    {
        $build = new Build(gpu: $this->card('Card', ['power_connectors' => $needs, 'psu_w' => $watts]), psu: $this->supply('Supply', $supply));
        $this->assertSame([$status, $status], [$build->status('gpu'), $build->status('psu')]);
    }

    public static function cards(): array
    {
        return [
            'enough' => ['fits', '1 x 16-pin'],
            'weak' => ['mismatch', '1 x 16-pin', ['watts' => 650]],
            'power not stated' => ['unknown', '1 x 16-pin', [], null],
            'an adapter' => ['unknown', '1 x 16-pin', ['pcie_16pin' => 0]],
            'nothing for an adapter' => ['mismatch', '1 x 16-pin', ['pcie_16pin' => 0, 'pcie_8pin' => 1]],
            'mixed' => ['fits', '2 x 8-pin + 1 x 6-pin'],
            'too few' => ['mismatch', '2 x 8-pin + 1 x 6-pin', ['pcie_8pin' => 2]],
            'a spare 16-pin is no 8-pin' => ['mismatch', '4 x 8-pin', ['pcie_16pin' => 2]],
            'no cable' => ['fits', 'none', ['pcie_8pin' => 0, 'pcie_16pin' => 0]],
            'not stated' => ['unknown', null],
            'from the board' => ['unknown', 'GC-HPWR'],
        ];
    }

    public function test_labels_speak_of_the_part_they_stand_at(): void
    {
        $build = new Build(gpu: $this->card('Card', ['length_mm' => 400]), psu: $this->supply('Weak', ['watts' => 500]), case: $this->case('Case'));
        $labels = fn (string $slot) => collect(Fit::checks($build, $slot))->where('state', 'mismatch')->pluck('label')->all();
        $this->assertSame([['Too long', 'Needs more power'], ['Too weak'], ['Too small for the card']], array_map($labels, ['gpu', 'psu', 'case']));
    }

    public function test_lengths_and_formats(): void
    {
        $case = $this->case('Case');
        $status = fn (string $slot, Model $part, PcCase $in) => (new Build(...[$slot => $part, 'case' => $in]))->status($slot);
        $this->assertSame('fits', $status('gpu', $this->card('Exact', ['length_mm' => 330]), $case));
        $this->assertSame('mismatch', $status('gpu', $this->card('Long', ['length_mm' => 330.5]), $case));
        $this->assertSame('mismatch', $status('psu', $this->supply('Long supply', ['length_mm' => 190]), $case));
        $this->assertSame('unknown', $status('psu', $this->supply('Small', ['form_factor' => 'SFX-L']), $case));
        $this->assertSame('fits', $status('psu', $this->supply('Any'), $this->case('No format', ['psu_form_factor' => null])));
        $open = $this->case('Bench', ['case_type' => 'Test Bench', 'max_gpu_mm' => null, 'max_psu_mm' => null, 'psu_form_factor' => null]);
        $this->assertSame('fits', $status('gpu', $this->card('Huge', ['length_mm' => 900]), $open));
        $this->assertNull((new Build(case: $case))->status('case'));
    }

    public function test_sizes_of_motherboards(): void
    {
        $sizes = fn (?string $listed, array $sizes) => array_map(fn ($size) => Fit::boardSize($size, new PcCase(['motherboards' => $listed])), $sizes);
        $this->assertSame(['fits', 'fits', 'mismatch', 'mismatch', 'mismatch', 'unknown'],
            $sizes('Micro-ATX, Mini-ITX', ['Micro ATX', 'Thin Mini-ITX', 'ATX', 'E-ATX', 'CEB', null]));
        $this->assertSame(['unknown', 'mismatch', 'unknown'], $sizes('E-ATX, ATX', ['CEB', 'XL-ATX', 'Mini-ITX']));
        $this->assertSame(['unknown'], $sizes(null, ['ATX']));
    }

    public function test_the_steps_after_the_required_parts(): void
    {
        [$card, $supply, $case] = [$this->card('Card'), $this->supply('Supply'), $this->case('Case')];
        $build = array_slice($this->base, 0, 3);
        StorageDevice::query()->update(['boards_count' => 1]);
        $this->builder($build)->assertSee('Choose a drive')->assertSee('storage='.$this->base['storage'].'&amp;step=cooler', false);
        // a link to a build without the optional parts still opens its summary
        $this->builder($this->base)->assertSee('Your build is ready')->assertSee('Choose a graphics card');
        $this->builder($this->base + ['step' => 'gpu'])->assertSee('Continue without a graphics card')->assertSee("gpu=$card->id&amp;step=psu", false);
        $this->builder($this->base + ['step' => 'psu'])->assertSee("psu=$supply->id&amp;step=case", false);
        $this->builder($this->base + ['step' => 'case'])->assertSee("case=$case->id\"", false);
        $all = $this->base + ['gpu' => $card->id, 'psu' => $supply->id, 'case' => $case->id];
        $this->builder($all)->assertSee('Your build is ready')->assertSee('300 mm long, the case takes up to 330 mm')
            ->assertSee('gives 750 W')->assertDontSee('Not confirmed for');
        $this->builder(['gpu' => $card->id])->assertSee('Choose a processor')->assertSee("gpu=$card->id", false);
        $this->get(PartPage::url($card, $this->base))->assertOk()->assertSee('Add to your build')->assertSee('step=psu', false);
    }

    public function test_the_build_warns_of_parts_that_do_not_go_together(): void
    {
        $small = $this->case('Small case', ['motherboards' => 'Micro-ATX, Mini-ITX', 'max_gpu_mm' => 250]);
        $card = $this->card('Card');
        $page = $this->builder($this->base + ['case' => $small->id, 'gpu' => $card->id, 'step' => 'memory'])->assertSee('These parts do not go together')
            ->assertSee('The motherboard is ATX, the case takes Micro-ATX, Mini-ITX.');
        $this->assertSame(1, substr_count($page->getContent(), '300 mm long, the case takes up to 250 mm.')); // once for the pair
        preg_match_all('/slot-(\w+)[^"]*is-conflict/', $page->getContent(), $marked);
        $this->assertEqualsCanonicalizing(['board', 'gpu', 'case'], $marked[1]);
        $this->builder($this->base + ['gpu' => $card->id, 'step' => 'memory'])->assertDontSee('do not go together')->assertDontSee('is-conflict');

        $old = Cpu::create(['key' => 'old', 'brand' => 'AMD', 'model' => 'Old', 'name' => 'Old', 'socket' => 'AM4']);
        $ddr4 = Memory::create(['key' => 'd4', 'vendor' => 'V', 'part_number' => 'D4', 'type' => 'DDR4', 'modules' => 2]);
        $this->builder(['cpu' => $old->id, 'memory' => $ddr4->id] + $this->base)->assertSee('Some parts do not go together')
            ->assertSee('The processor is for socket AM4, the motherboard has AM5.')->assertSee('The memory is DDR4, the motherboard takes DDR5.');
    }

    public function test_the_order_of_boards_for_a_case_and_the_chosen_part(): void
    {
        $this->board('A tiny board', 'Mini-ITX');
        $micro = $this->board('A micro board', 'Micro ATX');
        $case = $this->case('Case');
        $this->builder(['case' => $case->id, 'step' => 'board'])->assertSeeInOrder(['>Big board<', '>A micro board<', '>A tiny board<'], false);
        $this->builder(['case' => $case->id, 'board' => $micro->id, 'step' => 'board'])->assertSeeInOrder(['>A micro board<', '>Big board<', '>A tiny board<'], false);
        $this->builder(['case' => $case->id, 'board' => $micro->id, 'step' => 'board', 'sort' => '-name'])->assertSeeInOrder(['>Big board<', '>A tiny board<', '>A micro board<'], false);
    }

    public function test_the_order_with_other_parts_and_with_a_case_that_states_no_sizes(): void
    {
        $first = $this->board('A board', 'ATX');
        foreach ([$first->id, $this->base['board']] as $board) {
            Motherboard::find($board)->storageDevices()->attach($this->base['storage']);
        }
        StorageDevice::query()->update(['boards_count' => 2]);
        $build = ['storage' => $this->base['storage'], 'step' => 'board'];
        $this->builder($build)->assertSeeInOrder(['>A board<', '>Big board<'], false);
        $this->builder($build + ['board' => $this->base['board']])->assertSeeInOrder(['>Big board<', '>A board<'], false);
        $this->builder(['case' => $this->case('Silent', ['motherboards' => null])->id, 'step' => 'board'])->assertSee('Big board');
    }

    public function test_only_parts_that_fit_are_offered(): void
    {
        $card = $this->card('Chosen card');
        $this->supply('Strong');
        $this->supply('Stronger', ['watts' => 1000]);
        $this->supply('Weakling', ['watts' => 500]);
        $this->supply('Old cables', ['pcie_16pin' => 0]);
        $build = $this->base + ['gpu' => $card->id, 'step' => 'psu'];
        $this->builder($build)->assertSeeInOrder(['Strong', 'Stronger'])->assertDontSee('Weakling')->assertDontSee('Old cables')->assertSee('Show also 2 that do not fit');
        $this->builder($build + ['all' => 1])->assertSee('Weakling')->assertSee('Too weak')->assertSee('It would take an adapter')->assertSee('Show only power supplies that fit');

        $small = $this->case('Small case', ['motherboards' => 'Micro-ATX, Mini-ITX']);
        $this->case('Short case', ['max_gpu_mm' => 250]);
        $this->case('Good case');
        $this->builder($this->base + ['gpu' => $card->id, 'step' => 'case'])->assertSee('Good case')->assertDontSee('Small case')->assertDontSee('Short case');
        $this->card('Long card', ['length_mm' => 331]);
        $this->builder(['case' => $small->id, 'step' => 'gpu'])->assertSee('Chosen card')->assertDontSee('Long card');
        $this->board('Little board', 'Micro ATX');
        $this->builder(['case' => $small->id, 'step' => 'board'])->assertSee('Little board')->assertDontSee('Big board')->assertSee('Boards too large');
        $this->builder($this->base + ['case' => $small->id])->assertSee('Some parts do not go together')->assertSee('Too small for the board');
    }

    public function test_a_card_that_states_no_connectors_leaves_what_may_fit(): void
    {
        $card = $this->card('Silent card', ['power_connectors' => null]);
        $this->supply('Strong');
        $this->supply('Weakling', ['watts' => 500]);
        $this->builder(['gpu' => $card->id, 'step' => 'psu'])->assertSee('Strong')->assertSee('Not confirmed')->assertDontSee('Weakling');
    }

    public function test_the_filter_by_chip_does_not_clash_with_the_chosen_card(): void
    {
        $card = $this->card('Chosen card');
        $this->card('Radeon card', ['gpu' => 'Radeon RX 9070']);
        $this->builder(['gpu' => $card->id, 'step' => 'gpu', 'chip' => 'Radeon RX 9070'])->assertSee('Radeon card')->assertSee('1 result<', false)
            ->assertSee('name="gpu" value="'.$card->id.'"', false);
    }

    public function test_every_sorting_works(): void
    {
        [$card, $supply, $case] = [$this->card('Card'), $this->supply('Supply'), $this->case('Case')];
        foreach (['gpu', 'psu', 'case'] as $step) {
            foreach (array_keys(PartsCatalog::SORTS[$step]) as $name) {
                $this->builder(['gpu' => $card->id, 'psu' => $supply->id, 'case' => $case->id, 'step' => $step, 'sort' => "-$name"])
                    ->assertOk()->assertSee('aria-sort="descending"', false);
            }
        }
    }

    private function builder(array $query): TestResponse
    {
        return $this->get(route('builder', $query))->assertOk();
    }

    private function board(string $title, string $size): Motherboard
    {
        return Motherboard::forceCreate(['manufacturer_id' => $this->maker, 'title' => $title, 'link' => "https://x.test/$title", 'socket' => 'AM5',
            'memory_type' => 'DDR5', 'memory_slots' => 4, 'form_factor' => $size]);
    }

    private function card(string $name, array $more = []): GraphicsCard
    {
        return GraphicsCard::create($more + $this->part($name) + ['brand' => 'NVIDIA', 'gpu' => 'GeForce RTX 5070', 'memory_gb' => 12, 'length_mm' => 300,
            'power_connectors' => '1 x 16-pin', 'psu_w' => 750]);
    }

    private function supply(string $name, array $more = []): PowerSupply
    {
        return PowerSupply::create($more + $this->part($name) + ['watts' => 750, 'form_factor' => 'ATX', 'length_mm' => 150, 'pcie_16pin' => 1, 'pcie_8pin' => 3]);
    }

    private function case(string $name, array $more = []): PcCase
    {
        return PcCase::create($more + $this->part($name) + ['case_type' => 'Mid Tower', 'motherboards' => 'ATX, Micro-ATX, Mini-ITX', 'max_gpu_mm' => 330,
            'max_psu_mm' => 180, 'psu_form_factor' => 'ATX']);
    }

    private function part(string $name): array
    {
        return ['manufacturer_id' => $this->maker, 'name' => $name, 'link' => 'https://x.test/'.md5($name)];
    }
}
