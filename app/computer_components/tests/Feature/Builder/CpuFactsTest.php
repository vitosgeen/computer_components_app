<?php

namespace Tests\Feature\Builder;

use App\Models\Cpu;
use App\Models\Manufacturer;
use App\Models\Motherboard;
use App\Services\Builder\PartPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CpuFactsTest extends TestCase
{
    use RefreshDatabase;

    private Cpu $old;

    private Cpu $new;

    protected function setUp(): void
    {
        parent::setUp();
        config(['themes.frontend' => 'computer_components']);
        [$this->old, $this->new] = array_map(fn (string $name) => Cpu::create(['key' => $name, 'brand' => 'Intel', 'model' => $name, 'name' => $name, 'socket' => 'LGA1700']),
            ['Core i5-12600K', 'Core I5-14600K']);
    }

    public function test_the_chipsets_the_bios_and_the_memory_of_a_processor(): void
    {
        foreach ([1, 2, 3] as $i) {
            $this->board('B760', 'F1', 'F7');
        }
        $this->board('B760', 'F1', 'F1', 'DDR4');
        $this->board('B760', 'F1', null);
        $this->board('Z790', null, 'Latest Beta BIOS');
        $this->board('H610', null, '');
        $this->board('H610', 'F1', false); // the processor is not on its list
        $this->board('B760', '1.10', '1.20', 'DDR3', 'ASROCK'); // hidden
        $page = $this->get(PartPage::url($this->new))->assertOk()
            ->assertSee('<title>Intel Core i5-14600K: compatible motherboards, BIOS and memory | BuildYourPC</title>', false)
            ->assertSee('content="Intel Core i5-14600K is supported by the B760, H610 and Z790 chipsets, with DDR5 or DDR4 memory. See which of 7 boards need a BIOS update."', false)
            ->assertSee('href="'.url('/motherboards/b760').'"', false)->assertDontSee('href="'.url('/motherboards/z790').'"', false);
        $text = $this->text($page->getContent());
        foreach ([
            'Which chipsets support the Core i5-14600K? B760, H610 and Z790 7 boards have it',
            'DDR5 or DDR4 It depends on the board: DDR5 on 6 and DDR4 on 1.',
            'On 4 of 5 boards', '2 other boards do not state it clearly.',
            'B760 5 of 5 1 3 H610 1 of 2 Not stated Z790 1 of 1 0 1 ',
        ] as $part) {
            $this->assertStringContainsString($part, $text);
        }
        $text = $this->text($this->get(PartPage::url($this->old))->assertOk()->getContent());
        $this->assertStringContainsString('Does the Core i5-12600K need a BIOS update? Not on these boards The 6 boards that state a BIOS version take it', $text);
    }

    public function test_no_answers_without_boards_or_versions(): void
    {
        $this->board('B760', null, null);
        $this->board('B760', null, null);
        $this->get(PartPage::url($this->new))->assertOk()->assertDontSee('Which chipsets')->assertSee('<title>Intel Core i5-14600K: compatible motherboards | BuildYourPC</title>', false);
        $this->board('B760', null, null);
        $this->get(PartPage::url($this->new))->assertOk()->assertSee('Which chipsets')->assertSee('supported by the B760 chipset, with DDR5 memory. See 3 boards from')
            ->assertSee('Motherboards by chipset')->assertDontSee('BIOS update')->assertDontSee('Later BIOS')
            ->assertSee('<title>Intel Core i5-14600K: compatible motherboards and memory | BuildYourPC</title>', false);
    }

    public function test_many_chipsets_are_not_all_named_at_once(): void
    {
        foreach (['B660', 'B760', 'H610', 'H670', 'H770', 'Z690'] as $chipset) {
            $this->board($chipset, null, 'all');
        }
        $this->get(PartPage::url($this->new))->assertOk()->assertSee('B660, B760, H610, H670 and 2 more')->assertSee('H770')->assertSee('Z690');
    }

    public function test_spellings_of_chipsets_boards_without_one_and_numbers_as_names(): void
    {
        $this->board('B760', 'F1', 'F2', 'DDR4/DDR5');
        $this->board('b760', 'F1', 'F1', 'DDR4/DDR5');
        $this->board(null, 'F1', 'F1', null);
        $this->board('', 'F1', 'F1', null);
        $this->board('970', 'F1', 'F1', null);
        $text = $this->text($this->get(PartPage::url($this->new))->assertOk()->getContent());
        foreach (['B760 and 970 5 boards have it', 'DDR4 or DDR5 These boards have slots for both types.', 'On 1 of 5 boards This board needs a later BIOS',
            'B760 2 of 2 1 1 970 1 of 1 1 0 ', 'See which of 5 boards'] as $part) {
            $this->assertStringContainsString($part, $part === 'See which of 5 boards' ? $this->get(PartPage::url($this->new))->getContent() : $text);
        }
    }

    public function test_boards_that_do_not_state_the_memory(): void
    {
        foreach ([1, 2, 3] as $i) {
            $this->board('B760', null, 'F1', null);
        }
        $this->get(PartPage::url($this->new))->assertOk()->assertDontSee('What memory')->assertSee('supported by the B760 chipset. See 3 boards')
            ->assertSee(': compatible motherboards and BIOS | BuildYourPC</title>', false);
    }

    /** @param  string|false|null  $new  the BIOS for the new processor; false: the board does not list it */
    private function board(?string $chipset, ?string $old, string|false|null $new, ?string $memory = 'DDR5', string $maker = 'GIGABYTE'): void
    {
        $number = Motherboard::count() + 1;
        $board = Motherboard::forceCreate(['manufacturer_id' => (Manufacturer::firstWhere('name', $maker) ?? Manufacturer::forceCreate(['name' => $maker]))->id,
            'title' => "Board $number", 'link' => "https://x.test/$number", 'socket' => 'LGA1700', 'chipset' => $chipset, 'memory_type' => $memory]);
        if ($old !== null) {
            $board->cpus()->attach($this->old, ['bios' => $old]);
        }
        if ($new !== false) {
            $board->cpus()->attach($this->new, ['bios' => $new]);
        }
    }

    private function text(string $html): string
    {
        return html_entity_decode(preg_replace('/\s+/', ' ', strip_tags($html)), ENT_QUOTES);
    }
}
