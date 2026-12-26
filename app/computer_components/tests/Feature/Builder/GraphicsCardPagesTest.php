<?php

namespace Tests\Feature\Builder;

use App\Models\GraphicsCard;
use App\Models\Manufacturer;
use App\Models\PcCase;
use App\Models\PowerSupply;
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

    public function test_what_the_cards_of_a_chip_need(): void
    {
        $msi = Manufacturer::firstWhere('name', 'MSI')->id;
        foreach ([1, 2, 3] as $i) {
            PowerSupply::create(['manufacturer_id' => $msi, 'name' => "PSU $i", 'link' => "https://x.test/psu$i", 'watts' => 650]);
        }
        foreach ([301, 320, null] as $limit) {
            PcCase::create(['manufacturer_id' => $msi, 'name' => "Case $limit", 'link' => "https://x.test/case$limit", 'max_gpu_mm' => $limit]);
        }
        $this->card('MSI', 'GeForce RTX™ 5070 BIG', ['length_mm' => 338.5, 'psu_w' => 750, 'power_connectors' => '2 x 8-pin']);
        $this->card('MSI', 'GeForce RTX™ 5070 SILENT', ['power_connectors' => null]);
        $this->card('ASROCK', 'GeForce RTX™ 5070 HIDDEN', ['length_mm' => 100, 'psu_w' => 100]);

        $page = $this->get('/graphics-cards/geforce-rtx-5070')->assertOk()
            ->assertSee('<title>GeForce RTX 5070: power supply, card length and connectors | BuildYourPC</title>', false)
            ->assertSee('content="GeForce RTX 5070: the makers of 4 cards recommend a power supply of 650 to 750 W. The cards are 301 to 338.5 mm long. See which fit your case."', false)
            ->assertSee('What power supply does the GeForce RTX 5070 need?')->assertSee('650 W for 3 cards')->assertSee('href="'.url('/power-supplies/650w').'"', false)
            ->assertSee('750 W for 1 card')->assertDontSee('/power-supplies/750w', false)->assertSee('Not stated for 1 card')
            ->assertSee('1 × 16-pin on 3 cards, 2 × 8-pin on 1 card, not stated for 1 card.')
            ->assertSee('Shortest, 301 mm')->assertSee('Longest, 338.5 mm')->assertSee('The length is not stated for 1 card.')->assertSee(PartPage::url(GraphicsCard::firstWhere('name', 'like', '%BIG')));
        $text = preg_replace('/\s+/', ' ', strip_tags($page->getContent()));
        $this->assertStringContainsString('Of the 2 cases on our list that state it, 0 take the longest of these cards and 2 the shortest.', $text);

        $this->get('/graphics-cards/geforce-rtx-5070?maker='.$msi)->assertOk()->assertSee('What power supply')->assertSee('noindex, follow');
        foreach (['/graphics-cards', '/graphics-cards/nvidia', '/power-supplies/650w'] as $other) {
            $this->get($other)->assertOk()->assertDontSee('What power supply');
        }
    }

    public function test_cards_that_are_all_alike_or_state_nothing(): void
    {
        GraphicsCard::where('gpu', 'GeForce RTX 5070')->update(['length_mm' => 300]);
        $this->get('/graphics-cards/geforce-rtx-5070')->assertOk()->assertSee('300 mm long')->assertSee('650 W for 3 cards')
            ->assertSee('Power connectors on the card: 1 × 16-pin.')->assertDontSee('Shortest')->assertDontSee('that state it')->assertDontSee('not stated');
        PcCase::create(['manufacturer_id' => 2, 'name' => 'Large', 'link' => 'https://x.test/large', 'max_gpu_mm' => 400]);
        GraphicsCard::where('gpu', 'GeForce RTX 5070')->update(['power_connectors' => null]);
        GraphicsCard::where('name', 'not like', '%TRIO 1')->update(['psu_w' => 0]);
        $this->get('/graphics-cards/geforce-rtx-5070')->assertOk()->assertSee('takes even the longest of these cards')->assertDontSee('Power connectors on')
            ->assertSee('<title>GeForce RTX 5070: power supply and card length | BuildYourPC</title>', false)
            ->assertSee('the maker of 1 card recommends a power supply of 650 W. The cards are 300 mm long.');
        GraphicsCard::query()->update(['psu_w' => null]);
        $this->get('/graphics-cards/geforce-rtx-5070')->assertOk()->assertDontSee('What power supply')
            ->assertSee('GeForce RTX 5070 graphics cards: size, power connectors and power supply');
    }

    public function test_the_answers_are_on_the_first_page_only(): void
    {
        foreach (range(4, 60) as $i) {
            $this->card('MSI', "GeForce RTX™ 5070 TRIO $i");
        }
        $this->get('/graphics-cards/geforce-rtx-5070')->assertOk()->assertSee('What power supply');
        $this->get('/graphics-cards/geforce-rtx-5070?page=2')->assertOk()->assertDontSee('What power supply')
            ->assertSee('<title>GeForce RTX 5070 graphics cards, page 2: ', false);
    }

    public function test_the_chart_of_chips(): void
    {
        $this->card('MSI', 'GeForce RTX™ 5070 BIG', ['length_mm' => 338.5, 'psu_w' => 750, 'power_connectors' => 'none']);
        GraphicsCard::firstWhere('name', 'like', '%BIG')->update(['brand' => 'AMD']); // a mistake of its page
        $this->card('MSI', 'GeForce RTX™ 5070 SILENT', ['power_connectors' => null]);
        $this->card('ASROCK', 'GeForce RTX™ 5070 HIDDEN', ['length_mm' => 100, 'psu_w' => 100]);
        foreach (['Radeon RX 580', 'Radeon RX VEGA 64', 'Radeon RX 5700', 'Radeon RX 9070 XT'] as $chip) {
            foreach ([1, 2, 3] as $i) {
                $this->card('MSI', "$chip $i", ['brand' => 'AMD', 'gpu' => $chip, 'length_mm' => 300, 'psu_w' => 800, 'power_connectors' => null]);
            }
        }
        foreach ([1, 2, 3] as $i) {
            $this->card('MSI', "Bare $i", ['gpu' => 'GeForce GT 1010', 'psu_w' => 300]); // the length is not stated
        }
        $page = $this->get('/guides/gpu-power-supply-and-length')->assertOk()->assertDontSee('noindex')
            ->assertSee('<link rel="canonical" href="'.url('/guides/gpu-power-supply-and-length').'">', false)
            ->assertSee('for 5 graphics chips from AMD and NVIDIA, across 17 cards, as their makers state.')
            ->assertSeeInOrder(['Radeon RX 9070 XT', 'Radeon RX 5700', 'Radeon RX VEGA 64', 'Radeon RX 580', '800 W', '300 mm', 'Not stated'])
            ->assertSee('href="'.url('/graphics-cards/geforce-rtx-5070').'"', false)
            ->assertDontSee('GT 1010')->assertDontSee('href="'.url('/graphics-cards/radeon-rx-9070').'"', false); // one card, no page
        $this->assertStringContainsString('GeForce RTX 5070 650 to 750 W 301 to 338.5 mm 1 × 16-pin or no cable, not stated for 1 5 ',
            preg_replace('/\s+/', ' ', strip_tags($page->getContent())));
        foreach (['/guides', '/graphics-cards', '/graphics-cards/geforce-rtx-5070', '/sitemap.xml'] as $address) {
            $this->get($address)->assertOk()->assertSee(url('/guides/gpu-power-supply-and-length'));
        }
        $this->get('/graphics-cards/nvidia')->assertOk()->assertDontSee('gpu-power-supply-and-length');
    }

    public function test_the_chart_without_cards(): void
    {
        GraphicsCard::query()->delete();
        $this->get('/guides/gpu-power-supply-and-length')->assertOk()->assertDontSee('<table', false);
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
            ->assertSee($card->link)->assertSee('Start a build with it');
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
        $this->get('/builder')->assertOk()->assertSee('href="'.url('/graphics-cards').'"', false);
        $this->get('/builder?step=gpu')->assertOk()->assertSee('Choose a graphics card')->assertSee('TRIO 1');
    }

    private function card(string $maker, string $name, array $more = []): void
    {
        GraphicsCard::create($more + ['manufacturer_id' => Manufacturer::firstWhere('name', $maker)->id, 'name' => $name, 'link' => 'https://x.test/'.md5($name),
            'brand' => 'NVIDIA', 'gpu' => 'GeForce RTX 5070', 'memory_gb' => 12, 'memory_type' => 'GDDR7', 'power_connectors' => '1 x 16-pin', 'bus' => 'PCIe 5.0']);
    }
}
