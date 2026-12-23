<?php

namespace Tests\Feature\Builder;

use App\Models\GraphicsCard;
use App\Models\Manufacturer;
use App\Services\Builder\PartPage;
use App\Services\Builder\PartsCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GraphicsCardPagesTest extends TestCase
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
            $this->card('MSI', "GeForce RTX™ 5070 TRIO $i", ['length_mm' => 300 + $i, 'thickness_mm' => 49.5, 'psu_w' => 650]);
        }
        $this->card('ASUS', 'ASUS Prime Radeon™ RX 9070', ['brand' => 'AMD', 'gpu' => 'Radeon RX 9070', 'memory_gb' => 16, 'power_connectors' => null]);
        $this->card('ASUS', 'No specs', ['gpu' => null]);
        $this->card('ASROCK', 'Hidden card');
    }

    public function test_the_list_and_its_sections(): void
    {
        $this->get('/graphics-cards')->assertOk()->assertSee('<h1>Graphics cards</h1>', false)->assertSee('4 graphics cards, with their size')
            ->assertSee('GeForce RTX 5070 TRIO 1')->assertSeeInOrder(['12 GB', '301 mm', '49.5 mm', '650 W'])
            ->assertDontSee('No specs')->assertDontSee('Hidden card')->assertDontSee('noindex')
            ->assertSee('<option value="16" >16 GB</option>', false)
            ->assertSee('href="'.url('/graphics-cards/geforce-rtx-5070').'"', false)->assertDontSee('/graphics-cards/radeon-rx-9070"', false);
        $this->get('/graphics-cards/geforce-rtx-5070')->assertOk()->assertSee('<h1>GeForce RTX 5070 graphics cards</h1>', false)
            ->assertSee('3 graphics cards with the GeForce RTX 5070 chip')->assertDontSee('Prime');
        $this->get('/graphics-cards/nvidia')->assertOk()->assertSee('NVIDIA chips')->assertSee('/graphics-cards/geforce-rtx-5070"', false);
        $this->get('/graphics-cards/asrock')->assertNotFound();
    }

    public function test_a_maker_of_both_cards_and_chips(): void
    {
        foreach ([1, 2, 3] as $i) {
            $this->card('ASUS', "Arc $i", ['brand' => 'Asus', 'gpu' => "Arc $i"]);
        }
        $this->get('/graphics-cards?brand=Asus')->assertOk()->assertSee('3 results'); // /graphics-cards/asus has all cards from ASUS
    }

    public function test_filters_search_and_order(): void
    {
        $this->get('/graphics-cards?vram=16')->assertOk()->assertSee('Prime Radeon RX 9070')->assertDontSee('TRIO 1')->assertSee('noindex, follow');
        $this->get('/graphics-cards?q=rtx+5070+trio')->assertOk()->assertSee('3 results');
        $this->get('/graphics-cards?sort=-length')->assertOk()->assertSeeInOrder(['TRIO 3', 'TRIO 2', 'TRIO 1', 'Prime']);
        foreach (array_keys(PartsCatalog::SORTS['gpu']) as $name) {
            $this->get("/graphics-cards?sort=$name")->assertOk()->assertSee('aria-sort="ascending"', false);
            $this->get("/graphics-cards?sort=-$name")->assertOk()->assertSee('aria-sort="descending"', false);
        }
    }

    public function test_the_page_of_a_card(): void
    {
        $card = GraphicsCard::firstWhere('length_mm', 301);
        $this->assertSame(url("/graphics-cards/$card->id-msi-geforce-rtx-5070-trio-1"), PartPage::url($card));
        $this->get(PartPage::url($card))->assertOk()->assertSee('<h1>MSI GeForce RTX 5070 TRIO 1</h1>', false)
            ->assertSee('MSI GeForce RTX 5070 TRIO 1: size and power | BuildYourPC')
            ->assertSeeInOrder(['12 GB GDDR7', '301 mm', '1 × 16-pin', '650 W', 'Other GeForce RTX 5070 cards', 'TRIO 2', 'TRIO 3'])
            ->assertSee($card->link)->assertDontSee('Start a build with it');
        $this->get("/graphics-cards/$card->id")->assertStatus(301)->assertRedirect(PartPage::url($card));
        $this->get(PartPage::url(GraphicsCard::firstWhere('brand', 'AMD')))->assertOk()->assertSee('Not stated')->assertDontSee('Other Radeon');
        $this->get('/graphics-cards/'.GraphicsCard::firstWhere('name', 'No specs')->id)->assertNotFound();
        $this->get('/graphics-cards/'.GraphicsCard::firstWhere('name', 'Hidden card')->id)->assertNotFound();
    }

    public function test_photos_of_gigabyte(): void
    {
        $photo = 'https://static.gigabyte.com/StaticFile/Image/Global/a/Product/1';
        foreach ([$photo, "$photo/png/1000"] as $image) {
            $card = new GraphicsCard(['image' => $image]);
            $this->assertSame(["$photo/webp/200", "$photo/webp/500"], [$card->thumbnail(), $card->photo()]);
        }
    }

    public function test_all_cards_of_the_chip_are_one_click_away(): void
    {
        foreach (range(4, 15) as $i) {
            $this->card('MSI', "GeForce RTX™ 5070 TRIO $i");
        }
        $this->get(PartPage::url(GraphicsCard::first()))->assertSee('See all 15 graphics cards')->assertSee('href="'.url('/graphics-cards/geforce-rtx-5070').'"', false);
    }

    public function test_the_sitemap_the_menu_and_the_builder(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertSee(PartPage::url(GraphicsCard::first()))->assertSee(url('/graphics-cards/geforce-rtx-5070'))
            ->assertDontSee('hidden-card')->assertDontSee('no-specs');
        $this->get('/builder')->assertOk()->assertSee('href="'.url('/graphics-cards').'"', false)->assertDontSee('step=gpu', false);
        $this->get('/builder?step=gpu')->assertOk()->assertSee('Choose a processor');
    }

    private function card(string $maker, string $name, array $more = []): void
    {
        GraphicsCard::create($more + ['manufacturer_id' => Manufacturer::firstWhere('name', $maker)->id, 'name' => $name, 'link' => 'https://x.test/'.md5($name),
            'brand' => 'NVIDIA', 'gpu' => 'GeForce RTX 5070', 'memory_gb' => 12, 'memory_type' => 'GDDR7', 'power_connectors' => '1 x 16-pin', 'bus' => 'PCIe 5.0']);
    }
}
