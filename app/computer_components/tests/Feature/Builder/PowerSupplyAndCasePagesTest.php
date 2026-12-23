<?php

namespace Tests\Feature\Builder;

use App\Models\Manufacturer;
use App\Models\PcCase;
use App\Models\PowerSupply;
use App\Services\Builder\PartPage;
use App\Services\Builder\PartsCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PowerSupplyAndCasePagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['themes.frontend' => 'computer_components']);
        foreach (['ASUS', 'MSI', 'ASROCK'] as $name) {
            Manufacturer::forceCreate(['name' => $name]);
        }
        foreach ([1, 2, 3] as $i) {
            $this->supply('MSI', "MAG A750GL $i", ['length_mm' => 140 + $i]);
        }
        $this->supply('ASUS', 'ROG Thor 1200W', ['watts' => 1200, 'efficiency' => 'Platinum', 'pcie_16pin' => 2, 'pcie_16pin_w' => 600]);
        $this->supply('ASUS', 'TUF 550', ['watts' => 550, 'efficiency' => 'Bronze', 'pcie_16pin' => 0, 'molex' => 0, 'sata' => null]);
        $this->supply('ASROCK', 'Hidden supply');

        foreach ([1, 2, 3] as $i) {
            $this->case('MSI', "MAG Forge $i", ['max_gpu_mm' => 300 + $i]);
        }
        $this->case('ASUS', 'Cube', ['motherboards' => 'Micro-ATX, Mini-ITX', 'case_type' => null, 'radiators' => 'none', 'max_radiator_mm' => 0]);
        $this->case('ASUS', 'Hyperion', ['motherboards' => 'E-ATX, ATX, Micro-ATX, Mini-ITX', 'max_gpu_mm' => 460]);
        $this->case('MSI', 'MEG EM9', ['case_type' => 'Test Bench', 'max_gpu_mm' => null, 'max_cooler_mm' => null]);
        $this->case('MSI', 'Old case', ['max_gpu_mm' => null]);
    }

    public function test_power_supplies(): void
    {
        $this->get('/power-supplies')->assertOk()->assertSee('<h1>Power supplies</h1>', false)->assertSee('5 power supplies')->assertDontSee('Hidden')
            ->assertSeeInOrder(['ROG Thor', '1200 W', 'Platinum', '2 × 16-pin, 3 × 8-pin', 'A750GL 1', '1 × 16-pin, 3 × 8-pin', 'TUF 550', '3 × 8-pin'])
            ->assertSee('href="'.url('/power-supplies/750w').'"', false)->assertSee('750 W</option>', false);
        $this->get('/power-supplies/750w')->assertOk()->assertSee('<h1>750W power supplies</h1>', false)->assertSee('3 power supplies of 750W')->assertDontSee('Thor');
        $this->get('/power-supplies/750W')->assertStatus(301)->assertRedirect('/power-supplies/750w');
        $this->get('/power-supplies/gold')->assertOk()->assertSee('80 PLUS Gold power supplies');
        $this->get('/power-supplies?watts=750')->assertRedirect('/power-supplies/750w');
        $this->get('/power-supplies?sort=-efficiency')->assertSeeInOrder(['Thor', 'A750GL', 'TUF 550']);
        $this->get('/power-supplies/999w')->assertNotFound();
    }

    public function test_the_page_of_a_power_supply(): void
    {
        $supply = PowerSupply::firstWhere('watts', 750);
        $this->get("/power-supplies/$supply->id")->assertRedirect(PartPage::url($supply));
        $this->get(PartPage::url($supply))->assertOk()->assertSee('<h1>MSI MAG A750GL 1</h1>', false)->assertSee('80 PLUS Gold')
            ->assertSeeInOrder(['Other 750W power supplies', 'A750GL 2', '142 mm', 'A750GL 3'])->assertSee('href="'.url('/power-supplies/750w').'"', false)
            ->assertDontSee('Start a build with it');
        $this->get(PartPage::url(PowerSupply::firstWhere('watts', 1200)))->assertSee('2, up to 600 W')->assertDontSee('Other 1200W');
        $this->get(PartPage::url(PowerSupply::firstWhere('watts', 550)))->assertSee('<dt>Molex</dt><dd>None</dd>', false)->assertDontSee('<dt>SATA</dt>', false);
    }

    public function test_what_is_not_stated_differs_from_none(): void
    {
        $this->assertSame('None', PartPage::cells(new PowerSupply(['pcie_16pin' => 0, 'pcie_8pin' => 0]))[4]);
        $this->assertNull(PartPage::cells(new PowerSupply)[4]);
        $this->case('MSI', 'Unknown boards', ['motherboards' => null]);
        $this->get('/cases?sort=fits')->assertSeeInOrder(['Cube', 'Hyperion', 'Unknown boards']);
    }

    public function test_cases(): void
    {
        $this->get('/cases')->assertOk()->assertSee('<h1>Cases</h1>', false)->assertSee('6 cases')->assertDontSee('Old case')
            ->assertSeeInOrder(['MEG EM9', 'No limit'])->assertSee('Up to E-ATX')->assertSee('href="'.url('/cases/atx').'"', false);
        $this->get('/cases/atx')->assertOk()->assertSee('<h1>Cases for ATX motherboards</h1>', false)->assertSee('5 cases that take ATX motherboards')
            ->assertSee('Hyperion')->assertDontSee('Cube');
        $this->get('/cases/micro-atx')->assertOk()->assertSee('6 cases that take')->assertSee('Cube');
        $this->get('/cases/e-atx')->assertNotFound(); // a single case is not a section
        $this->get('/cases?fits=E-ATX')->assertOk()->assertSee('1 result<', false)->assertSee('Hyperion');
        $this->get('/cases?fits=atx')->assertRedirect('/cases/atx');
        $this->get('/cases?sort=-fits')->assertSeeInOrder(['Hyperion', 'Forge', 'Cube']);
    }

    public function test_the_page_of_a_case(): void
    {
        $this->get(PartPage::url(PcCase::firstWhere('name', 'MAG Forge 1')))->assertOk()
            ->assertSeeInOrder(['301 mm', '165 mm', 'Front 360 mm, top 240 mm', '486 × 473 × 220 mm', 'without the drive cage', 'Other cases from MSI', 'MAG Forge 2'])
            ->assertDontSee('Old case');
        $this->get(PartPage::url(PcCase::firstWhere('name', 'Cube')))->assertSee('<dt>Largest radiators</dt><dd>None</dd>', false)
            ->assertSee('href="'.url('/cases').'"', false);
        $this->get(PartPage::url(PcCase::firstWhere('name', 'MEG EM9')))->assertSee('No limit');
        $this->get('/cases/'.PcCase::firstWhere('name', 'Old case')->id)->assertNotFound();
    }

    public function test_every_sorting_works(): void
    {
        foreach (['psu' => 'power-supplies', 'case' => 'cases'] as $slot => $kind) {
            foreach (array_keys(PartsCatalog::SORTS[$slot]) as $name) {
                $this->get("/$kind?sort=$name")->assertOk()->assertSee('aria-sort="ascending"', false);
                $this->get("/$kind?sort=-$name")->assertOk()->assertSee('aria-sort="descending"', false);
            }
        }
    }

    public function test_the_sitemap_and_the_menu(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertSee(url('/power-supplies/750w'))->assertSee(url('/cases/micro-atx'))
            ->assertSee(PartPage::url(PcCase::first()))->assertSee(PartPage::url(PowerSupply::first()))->assertDontSee('old-case')->assertDontSee('hidden');
        foreach (PartPage::KINDS as $kind => $slot) {
            $this->get('/')->assertSee('href="'.url("/$kind").'"', false);
        }
    }

    private function supply(string $maker, string $name, array $more = []): void
    {
        PowerSupply::create($more + $this->part($maker, $name) + ['watts' => 750, 'efficiency' => 'Gold', 'form_factor' => 'ATX', 'length_mm' => 140,
            'pcie_16pin' => 1, 'pcie_8pin' => 3, 'cpu_connectors' => 2, 'sata' => 8, 'molex' => 4]);
    }

    private function case(string $maker, string $name, array $more = []): void
    {
        PcCase::create($more + $this->part($maker, $name) + ['case_type' => 'Mid Tower', 'motherboards' => 'ATX, Micro-ATX, Mini-ITX', 'max_gpu_mm' => 400,
            'max_cooler_mm' => 165, 'max_psu_mm' => 180, 'radiators' => 'front 360, top 240', 'max_radiator_mm' => 360, 'size_mm' => '486 x 473 x 220']);
    }

    private function part(string $maker, string $name): array
    {
        return ['manufacturer_id' => Manufacturer::firstWhere('name', $maker)->id, 'name' => $name, 'link' => 'https://x.test/'.md5($name)];
    }
}
