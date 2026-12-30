<?php

namespace Tests\Feature\Prices;

use App\Models\Cpu;
use App\Models\GraphicsCard;
use App\Models\Manufacturer;
use App\Models\Memory;
use App\Models\Motherboard;
use App\Models\PcCase;
use App\Services\Prices\EbayOffers;
use App\Services\Prices\MemorySpecs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class EbayOffersTest extends TestCase
{
    use RefreshDatabase;

    private int $card;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Http::preventStrayRequests();
        config(['shops.ebay.client_id' => 'id', 'shops.ebay.client_secret' => 'secret']);
        $maker = Manufacturer::forceCreate(['name' => 'MSI'])->id;
        $card = fn (string $name) => GraphicsCard::forceCreate(['manufacturer_id' => $maker, 'link' => $name, 'name' => $name,
            'gpu' => 'RTX 4070', 'memory_gb' => 12, 'memory_type' => 'GDDR6X'])->id;
        $this->card = $card('GeForce RTX 4070 VENTUS 2X 12G');
        $card('GeForce RTX 4070 VENTUS 2X 12G OC');
    }

    public function test_it_keeps_only_listings_of_the_part_and_the_cheapest_first(): void
    {
        $name = 'MSI GeForce RTX 4070 VENTUS 2X 12G';
        $this->listings([
            $this->item("$name Graphics Card", 500, 30),
            $this->item("NEW Sealed $name GDDR6X", 520, 0),
            $this->item("$name Black", 510),
            $this->item("$name Video Card", 600, 0),
            $this->item("$name OC", 400),
            $this->item("$name Empty Box Only", 20),
            $this->item("Brand New $name GDDR6X Graphics Card Original Box", 420), // cut before "Only"?
            $this->item('MSI GeForce RTX 4070 VENTUS 3X 12G 2x HDMI Graphics Card', 480),
            $this->item("$name Graphics", 90), // too cheap
            $this->item('Heatsink for '.$name, 400),
            $this->item("$name Graphics Card Cooling Fan", 400),
            $this->item("$name + Ryzen 7 5800X", 400),
            $this->item("$name 16 GB", 400),
            $this->item("2x $name", 400),
            $this->item("ZOTAC RTX 4080 better than $name", 450),
            $this->item('GeForce RTX 4070 VENTUS 2X 12G', 450), // no maker
            $this->item($name, 450, 0, ['itemGroupType' => 'SELLER_DEFINED_VARIATIONS']),
            $this->item($name, 450, 0, ['price' => ['value' => '450', 'currency' => 'EUR']]),
        ]);
        $offers = app(EbayOffers::class)->of('gpu', $this->card);
        $this->assertSame([[520.0, 0.0], [500.0, 30.0], [600.0, 0.0]], array_map(fn ($o) => [$o['price'], $o['shipping']], $offers));
        $this->assertSame('https://ebay.test/520', $offers[0]['url']);

        app(EbayOffers::class)->of('gpu', $this->card);
        Http::assertSentCount(2); // the token and one search
        Http::assertSent(fn ($r) => str_contains($r->url(), 'item_summary') && $r['q'] === 'msi rtx 4070 ventus 2x'
            && $r->hasHeader('Authorization', 'Bearer token'));

        $this->travel(6)->hours();
        app(EbayOffers::class)->of('gpu', $this->card);
        Http::assertSentCount(4);
    }

    public function test_processors_and_memory(): void
    {
        $cpu = Cpu::forceCreate(['key' => 'a', 'brand' => 'AMD', 'model' => '5600', 'name' => 'Ryzen 5 5600'])->id;
        $memory = Memory::forceCreate(['key' => 'm', 'vendor' => 'Corsair', 'part_number' => 'CMK32GX5M2B5600C36 ver 4.43', 'modules' => 2])->id;
        $this->listings([$this->item('AMD Ryzen 5 5600X 6-Core', 150), $this->item('Ryzen 5 5600 Desktop Processor', 100),
            $this->item('Corsair Vengeance 32GB CMK32GX5M2B5600C36 DDR5', 120), $this->item('Corsair CMK32GX5M2B5600C36W', 110),
            $this->item('ASUS B650 + Corsair CMK32GX5M2B5600C36 Bundle', 90), $this->item('AMD Ryzen 5 5600 Processor 2 Pack', 90),
            $this->item('AMD Ryzen 5 5600 Processor + MSI B550M', 90),
            $this->item('NEW 2x Corsair Vengeance CMK32GX5M2B5600C36 DDR5', 240), $this->item('Corsair CMK32GX5M2B5600C36-W DDR5', 115),
            $this->item('Corsair CMK32GX5M2B5600C36 16GB (1x16GB) DDR5', 70), $this->item('Corsair CMK32GX5M2B5600C36 (2 x 16GB)', 125),
            $this->item('AMD Ryzen 5 5600 6-Core 12-Thread Unlocked Desktop Processor Socket AM4 Com...', 95)]);
        $prices = fn (string $kind, int $id) => array_column(app(EbayOffers::class)->of($kind, $id), 'price');
        $this->assertSame([100.0], $prices('cpu', $cpu));
        $this->assertSame([120.0, 125.0], $prices('memory', $memory));
        $this->assertSame([], $prices('memory', 999));
    }

    public function test_titles_as_sellers_write_them(): void
    {
        $cpu = Cpu::forceCreate(['key' => 'g', 'brand' => 'AMD', 'model' => '5600G', 'name' => 'Ryzen 5 5600G'])->id;
        $small = GraphicsCard::forceCreate(['manufacturer_id' => Manufacturer::first()->id, 'link' => 's', 'name' => 'GeForce RTX 5060 Ti VENTUS 8G',
            'gpu' => 'RTX 5060 Ti', 'memory_gb' => 8, 'memory_type' => 'GDDR7'])->id;
        GraphicsCard::forceCreate(['manufacturer_id' => Manufacturer::first()->id, 'link' => 'b', 'name' => 'GeForce RTX 5060 Ti VENTUS 16G',
            'gpu' => 'RTX 5060 Ti', 'memory_gb' => 16, 'memory_type' => 'GDDR7']);
        $memory = Memory::forceCreate(['key' => 'e', 'vendor' => 'Micron', 'part_number' => 'MTA18ASF2G72AZ-2G6E2'])->id;
        $this->listings([
            $this->item('AMD Ryzen 5 5600G 6-Core 12-Thread 3.9GHz AM4 Desktop Processor Radeon Graphics', 170),
            $this->item('100-100000252BOX AMD Ryzen 5 5600G 6-Core 3.90GHz 16MB 65W AM4 Processor', 180),
            $this->item('AMD Ryzen 5 5600G Cooling Fan Heatsink', 175),
            $this->item('MSI RTX 5060 Ti 8GB VENTUS GDDR7 Graphics Card', 400),
            $this->item('MSI RTX 5060 Ti VENTUS Graphics Card', 380), // 8 or 16 GB?
            $this->item('MSI RTX 5060 Ti VENTUS 16GB Graphics Card', 390),
            $this->item('New AMD Ryzen 5 5600G Socket AM4 CPU Cooler', 160),
            $this->item('NEW 2x AMD Ryzen 5 5600G Processor', 300),
            $this->item('16GB DDR4 Micron MTA18ASF2G72AZ-2G6E2 Equivalent Server Memory', 90),
        ]);
        $prices = fn (string $kind, int $id) => array_column(app(EbayOffers::class)->of($kind, $id), 'price');
        $this->assertSame([170.0, 180.0], $prices('cpu', $cpu));
        $this->assertSame([400.0], $prices('gpu', $small));
        $this->assertSame([], $prices('memory', $memory));
    }

    public function test_a_list_asks_once_for_all_cards_of_the_maker_with_the_chip(): void
    {
        $oc = GraphicsCard::where('name', 'like', '% OC')->sole()->id;
        $slim = GraphicsCard::forceCreate(['manufacturer_id' => Manufacturer::first()->id, 'link' => 'slim', 'name' => 'GeForce RTX 4070 GAMING SLIM 12G',
            'gpu' => 'RTX 4070', 'memory_gb' => 12, 'memory_type' => 'GDDR6X'])->id;
        $name = 'MSI GeForce RTX 4070 VENTUS 2X 12G';
        $this->listings([
            $this->item("$name Graphics Card", 500, 0, ['itemLocation' => ['country' => 'CN']]),
            $this->item("$name Video Card", 550, 0, ['itemLocation' => ['country' => 'US']]),
            $this->item("$name OC Graphics Card", 480, 0, ['itemLocation' => ['country' => 'CN']]),
        ]);
        $ebay = app(EbayOffers::class);
        $this->assertFalse($ebay->knownInList('gpu', $oc));
        $rows = array_map(fn (int $id) => array_map(fn ($o) => [$o['price'], $o['similar']], $ebay->inList('gpu', $id)), [$this->card, $oc, $slim]);
        $this->assertSame([[[550.0, null]], [[480.0, null]], [[480.0, $oc]]], $rows); // from the USA first, else from abroad, else a similar one
        Http::assertSentCount(2); // the token and one search
        Http::assertSent(fn ($r) => str_contains($r->url(), 'item_summary') && $r['q'] === 'msi rtx 4070');
        $this->assertTrue($ebay->knownInList('gpu', $oc));
        $this->assertFalse($ebay->known('gpu', $oc)); // the page of the part searches for more offers

        $this->travel(6)->hours();
        $this->assertFalse($ebay->knownInList('gpu', $oc));
    }

    public function test_a_list_reads_three_pages_at_most(): void
    {
        $this->listings(array_fill(0, 200, $this->item('MSI GeForce RTX 4070 VENTUS 2X 12G', 500)));
        app(EbayOffers::class)->inList('gpu', $this->card);
        Http::assertSentCount(4);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'item_summary') && (int) $r['offset'] === 400);
    }

    public function test_a_waiting_row_does_not_repeat_a_search_that_failed(): void
    {
        $this->listings([]);
        Cache::put('ebay-pause', true, 60);
        try {
            app(EbayOffers::class)->inList('gpu', $this->card);
            $this->fail('It asked eBay');
        } catch (RuntimeException) {
            Http::assertNothingSent();
        }
    }

    public function test_expired_listings_are_deleted(): void
    {
        $row = fn (string $key, int $seconds) => DB::table('cache')->insert(['key' => $key, 'value' => 'x', 'expiration' => now()->getTimestamp() + $seconds]);
        $row('old', -1);
        $row('current', 60);
        $this->artisan('schedule:run')->assertSuccessful();
        $this->assertSame(['current'], DB::table('cache')->pluck('key')->all());
    }

    public function test_other_countries_and_then_similar_models(): void
    {
        $maker = Manufacturer::forceCreate(['name' => 'COLORFUL'])->id;
        $board = fn (string $title, string $memory = 'DDR5') => Motherboard::forceCreate(['manufacturer_id' => $maker, 'title' => $title, 'model' => $title,
            'orig_id' => $title, 'link' => $title, 'socket' => 'LGA1700', 'chipset' => 'Z790', 'memory_type' => $memory])->id;
        $board('BATTLE-AX Z790M-PLUS D4 V20', 'DDR4');
        $plus = $board('BATTLE-AX Z790M-PLUS D5 V20');
        $ak = $board('BATTLE-AX Z790AK-PLUS D5 V20');
        $china = ['itemLocation' => ['country' => 'CN']];
        $abroad = Http::response(['itemSummaries' => [
            $this->item('New Colorful BATTLE-AX Z790M-PLUS D5 V20 LGA1700 mATX Motherboard FedEx or DHL', 308, 0, $china),
            $this->item('New COLORFUL Z790M-PLUS D5 V20 mainboard delivery fast', 299, 0, $china), // without the series
            $this->item('New COLORFUL Z790M-PLUS D4 V20 mainboard', 200, 0, $china),
            $this->item('New COLORFUL Z790M-PLUS D5 V20 AX mainboard', 250, 0, $china), // another variant, not the end of "BATTLE-AX"
            $this->item('ASUS PRIME Z790M-PLUS D5 V20', 190, 0),
            $this->item('IO Shield for COLORFUL Z790M-PLUS D5 V20', 9, 0),
        ]]);
        Http::fake(['*/token' => Http::response(['access_token' => 'token', 'expires_in' => 7200]),
            '*item_summary*' => fn ($request) => str_contains($request['filter'], 'itemLocationCountry') ? Http::response(['total' => 0]) : $abroad]);
        $offers = fn (int $id) => array_map(fn ($o) => [$o['price'], $o['country'], $o['similar']], app(EbayOffers::class)->of('board', $id));

        $this->assertSame([[299.0, 'CN', null], [308.0, 'CN', null]], $offers($plus));
        Http::assertSentCount(3);
        $this->assertSame([[299.0, 'CN', $plus]], $offers($ak)); // the cheapest of the model, not the board for DDR4
        $this->assertSame(['colorful battle ax z790ak plus d5 v20', 'z790ak plus d5 v20', 'colorful Z790'],
            Http::recorded(fn ($r) => str_contains($r->url(), 'item_summary'))->map(fn ($pair) => $pair[0]['q'])->slice(-3)->values()->all());

        config(['themes.frontend' => 'computer_components']);
        $this->get("/motherboards/$ak/offers")->assertOk()->assertSeeInOrder(['Similar models', 'Other Z790 boards of the same maker with DDR5 memory',
            'It is the', "/motherboards/$plus-colorful-battle-ax-z790m-plus-d5-v20", '$299.00', 'Ships from China', 'import duty']);
        $this->get("/motherboards/$plus/offers")->assertOk()->assertSee('Ships from China')->assertDontSee('Similar models');
    }

    public function test_memory_with_the_same_specs(): void
    {
        config(['cache.default' => 'database']); // as on the site: it gives no objects back
        $memory = fn (string $vendor, string $number, int $gb, string $speed, string $type = 'DDR5') => Memory::forceCreate(['key' => $number, 'vendor' => $vendor,
            'part_number' => $number, 'type' => $type, 'speed' => $speed, 'module_gb' => $gb, 'modules' => 1, 'size' => "{$gb}GB"]);
        $kit = $memory('KINGSTON', 'KF580C38RSAK2-48', 24, '4800'); // the list tells the speed without XMP
        $white = $memory('KINGSTON', 'KF580C38RWAK2-48', 24, '8000');
        $single = $memory('Kingston FURY', 'KF580C38RSA-24', 24, '8000');
        $this->listings([
            $this->item('Kingston FURY Renegade 48GB (2×24GB) 8000MT/s DDR5 CL38 KF580C38RWAK2-48', 900, 0),
            $this->item('Kingston FURY 48GB 2x24 DDR5 8000 RAM', 950, 0),
            $this->item('Kingston FURY 24GB DDR5-8000 Memory', 500, 0),
            $this->item('Kingston FURY 32GB (2x16GB) DDR5 8000MHz', 400, 0),
            $this->item('Kingston FURY 48GB (2x24GB) DDR5 6000MHz', 400, 0),
            $this->item('Kingston FURY 48GB (2x24GB) DDR5 8000MHz SODIMM', 400, 0),
            $this->item('Kingston FURY 48GB (2x24GB) DDR5 8000MHz KF580S38IBK2-48', 400, 0), // for laptops by the number
            $this->item('Corsair 48GB (2x24GB) DDR5 8000MHz', 400, 0),
        ]);
        $offers = fn (Memory $of) => array_map(fn ($o) => [$o['price'], $o['similar']], app(EbayOffers::class)->of('memory', $of->id));

        $this->assertSame([[900.0, $white->id], [950.0, true]], $offers($kit)); // kits of two, as the part is
        Http::assertSentCount(4); // the token, two for the part and one for the specs
        $this->travel(2)->hours();
        $this->assertSame([[500.0, true], [900.0, $white->id], [950.0, true]], $offers($single));
        Http::assertSentCount(7); // a new token and two for the part: the search for the specs is not repeated
        $this->assertSame([[900.0, null]], $offers($white));

        config(['themes.frontend' => 'computer_components']);
        $this->get("/memory/$kit->id/offers")->assertOk()->assertSeeInOrder(['Nobody sells exactly this part', 'Similar models',
            'Other DDR5 memory of the same maker with 24 GB in a module at 8000 MT/s', 'It is the', 'KF580C38RWAK2-48']);
        $this->travel(2)->hours();
        $this->assertTrue(app(EbayOffers::class)->known('memory', $single->id));
        $this->travel(31)->minutes(); // four and a half hours since eBay gave the listings, not since they were chosen
        $this->assertFalse(app(EbayOffers::class)->known('memory', $single->id));
    }

    public function test_cases_with_as_much_room(): void
    {
        config(['cache.default' => 'database', 'themes.frontend' => 'computer_components']);
        $makers = ['MSI' => Manufacturer::where('name', 'MSI')->value('id'), 'GIGABYTE' => Manufacturer::forceCreate(['name' => 'GIGABYTE'])->id,
            'ASUS' => Manufacturer::forceCreate(['name' => 'ASUS'])->id];
        $case = fn (string $maker, string $name, array $more = []) => PcCase::forceCreate($more + ['manufacturer_id' => $makers[$maker],
            'link' => $name, 'name' => $name, 'model' => '', 'motherboards' => 'ATX, Micro-ATX, Mini-ITX', 'max_gpu_mm' => 400, 'max_cooler_mm' => 170, 'max_psu_mm' => 200,
            'psu_form_factor' => 'ATX', 'max_radiator_mm' => 360, 'size_mm' => '480 x 450 x 220'])->id;
        $quiet = $case('MSI', 'MPG QUIETUDE 100S');
        $glass = $case('GIGABYTE', 'C301 GLASS', ['max_gpu_mm' => 365]); // a little less room
        $pano = $case('MSI', 'MAG PANO 110R PZ');
        $case('MSI', 'MAG FORGE 112R', ['max_gpu_mm' => 330]);
        $case('MSI', 'MAG FORGE 120A', ['max_radiator_mm' => 240]);
        $case('ASUS', 'ROG Hyperion GR701', ['motherboards' => 'E-ATX, ATX']);
        $case('ASUS', 'ROG Strix Helios', ['size_mm' => '600 x 600 x 250']);
        $case('ASUS', 'ROG Z11', ['psu_form_factor' => 'SFX']);
        $this->listings([
            $this->item('MSI MAG PANO 110R PZ computer case Midi Tower Black 4711377231565', 150, 0),
            $this->item('MSI MAG PANO 110R PZ computer case Midi Tower Black 4711377231565', 150, 0, ['itemWebUrl' => 'https://ebay.test/150?hash=2']),
            $this->item('Gigabyte C301 GLASS Mid Tower PC Case, 4x 120mm ARGB Fans', 140, 0),
            $this->item('MSI MAG FORGE 112R Case', 140, 0),
            $this->item('MSI MAG FORGE 120A Case', 140, 0),
            $this->item('ASUS ROG Hyperion GR701 Case', 140, 0),
            $this->item('ASUS ROG Strix Helios Case', 140, 0),
            $this->item('ASUS ROG Z11 Case', 140, 0),
            $this->item('Side Panel for MSI MAG PANO 110R PZ Case', 130, 0),
            $this->item('MSI MAG PANO 110R PZ Tempered Glass Side Panel', 130, 0),
            $this->item('MSI MAG PANO 110R PZ 3x 120mm ARGB Fans', 130, 0),
            $this->item('MSI MAG PANO 110R PZ 120mm Case Fan', 130, 0),
            $this->item('Gigabyte C301 GLASS Mini Mid Tower Case', 130, 0), // another model
            $this->item('Corsair 3200D ATX Mid Tower Case', 135, 0),
        ]);
        $offers = fn (int $id) => array_map(fn ($o) => [$o['price'], $o['similar']], app(EbayOffers::class)->of('case', $id));

        $this->assertSame([[140.0, $glass], [150.0, $pano]], $offers($quiet));
        $sent = count(Http::recorded());
        $this->assertSame([[140.0, null]], $offers($glass));
        Http::assertSentCount($sent + 1); // the searches for all cases are not repeated
        $links = array_column(Cache::get('ebay-cases-1')[0], 'itemWebUrl');
        $this->assertContains('https://ebay.test/150', $links);
        $this->assertNotContains('https://ebay.test/150?hash=2', $links); // the same listing

        $this->get("/cases/$quiet/offers")->assertOk()->assertSeeInOrder(['Similar models', 'Cases of any maker that take motherboards of the same size',
            'It is the', 'C301 GLASS', 'Up to 365 mm cards, 170 mm coolers, 360 mm radiators']);
    }

    public function test_the_specs_in_titles_and_part_numbers(): void
    {
        $specs = fn (?MemorySpecs $s) => $s ? "$s->type $s->modules x $s->gb $s->speed" : null;
        foreach ([
            'G.SKILL Trident Z5 32GB 16Gx2 DDR5 6000' => 'DDR5 2 x 16 6000',
            'Corsair Vengeance 32GB (2x16) DDR5 6000MHz' => 'DDR5 2 x 16 6000',
            'G.Skill Trident Z5 Neo 64GB DDR5 6000MHz F5-6000J3040G32GX2-TZ5NR' => 'DDR5 2 x 32 6000',
            'G.Skill Trident Z 32GB DDR4 3200MHz F4-3200C16D-32GTZR' => 'DDR4 2 x 16 3200',
            'G.SKILL Flare X5 32GB (2x16GB) DDR5 6000 AMD Ryzen 7000 EXPO' => 'DDR5 2 x 16 6000',
            'Kingston Fury 32GB (2x16GB) DDR5 RAM AMD Ryzen 7000' => null,
            'Corsair Vengeance 16GB DDR4 3200MHz Non-ECC' => 'DDR4 1 x 16 3200',
            'Corsair Vengeance 48GB Kit DDR5 6000MHz' => null, // of how many modules?
            'Corsair Vengeance 32GB (2x16GB) DDR5 5600MHz CMSX32GX5M2A5600C48' => null,
            'Crucial 16GB DDR5 5600MHz 262-Pin CT16G56C46S5' => null,
            'TeamGroup RAM Team D5 6000 C30 Delta RGB EXPO K2 32GB DDR5 FF7D532G6000HC30DC01' => 'DDR5 2 x 16 6000',
            'Team Delta 6000 K2 32GB DDR5' => null,
            'Crucial 32GB DDR5 5600MHz ECC UDIMM' => null,
            'Micron 16GB DDR4 3200 or DDR5 4800' => null,
        ] as $title => $expected) {
            $this->assertSame($expected, $specs(MemorySpecs::inTitle($title)), $title);
        }
        foreach (['HX434C16FB3K2/16' => 'DDR4 2 x 8 3466', 'KF426C16BB/8' => 'DDR4  x 8 2666', 'AX4U320038G16A-DT60' => 'DDR4  x 8 3200',
            'HX432S20IB2/8' => null, 'KVR32E22S8/8' => null] as $number => $expected) {
            $this->assertSame($expected, $specs(MemorySpecs::of(Memory::forceCreate(['key' => $number, 'vendor' => 'Kingston', 'part_number' => $number,
                'type' => 'DDR4', 'speed' => '2133', 'module_gb' => 8, 'modules' => 1]))), $number);
        }
    }

    public function test_it_asks_again_when_the_connection_breaks(): void
    {
        Http::fake(['*/token' => Http::response(['access_token' => 'token', 'expires_in' => 7200]), '*item_summary*' => Http::sequence()
            ->pushFailedConnection()->push(['itemSummaries' => [$this->item('MSI GeForce RTX 4070 VENTUS 2X 12G', 500)]])]);
        $this->assertCount(1, app(EbayOffers::class)->of('gpu', $this->card));
    }

    public function test_affiliate_links(): void
    {
        config(['shops.ebay.campaign' => '123']);
        $this->listings([$this->item('MSI GeForce RTX 4070 VENTUS 2X 12G', 500, 0, ['itemAffiliateWebUrl' => 'https://ebay.test/paid'])]);
        $this->assertSame('https://ebay.test/paid', app(EbayOffers::class)->of('gpu', $this->card)[0]['url']);
        Http::assertSent(fn ($r) => str_contains($r->header('X-EBAY-C-ENDUSERCTX')[0] ?? '', 'affiliateCampaignId=123'));
    }

    public function test_failures_are_told_and_not_remembered(): void
    {
        Http::fake(['*/token' => Http::response(['access_token' => 'token', 'expires_in' => 7200]),
            '*item_summary*' => Http::sequence()->push(['errors' => [['message' => 'Insufficient permissions']]], 403)->whenEmpty(Http::response(['total' => 0]))]);
        $this->artisan("app:ebay-offers gpu {$this->card}")->assertFailed()->expectsOutputToContain('eBay answered 403: Insufficient permissions');
        $this->artisan("app:ebay-offers gpu {$this->card}")->assertSuccessful()->expectsOutputToContain('no offers');
        $this->artisan('app:ebay-offers tv 1')->assertFailed();
    }

    public function test_the_day_limit_and_missing_keys(): void
    {
        $this->listings([]);
        config(['shops.ebay.requests_a_day' => 0]);
        $this->assertStringContainsString('used up', $this->failure());
        config(['shops.ebay.requests_a_day' => 10, 'shops.ebay.client_secret' => null]);
        Cache::flush();
        $this->assertStringContainsString('EBAY_CLIENT_SECRET is not set', $this->failure());
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'item_summary'));
    }

    private function failure(): string
    {
        try {
            app(EbayOffers::class)->of('gpu', $this->card);
        } catch (RuntimeException $e) {
            return $e->getMessage();
        }

        return '';
    }

    private function listings(array $items): void
    {
        Http::fake(['*/token' => Http::response(['access_token' => 'token', 'expires_in' => 7200]), '*' => Http::response(['itemSummaries' => $items])]);
    }

    private function item(string $title, int $price, ?int $shipping = null, array $more = []): array
    {
        return $more + ['title' => $title, 'price' => ['value' => "$price.00", 'currency' => 'USD'], 'itemWebUrl' => "https://ebay.test/$price"]
            + ($shipping === null ? [] : ['shippingOptions' => [['shippingCost' => ['value' => "$shipping.00", 'currency' => 'USD']]]]);
    }
}
