<?php

namespace Tests\Feature\Prices;

use App\Models\Cpu;
use App\Models\GraphicsCard;
use App\Models\Manufacturer;
use App\Models\Memory;
use App\Services\Prices\EbayOffers;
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

    public function test_expired_listings_are_deleted(): void
    {
        $row = fn (string $key, int $seconds) => DB::table('cache')->insert(['key' => $key, 'value' => 'x', 'expiration' => now()->getTimestamp() + $seconds]);
        $row('old', -1);
        $row('current', 60);
        $this->artisan('schedule:run')->assertSuccessful();
        $this->assertSame(['current'], DB::table('cache')->pluck('key')->all());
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
            '*item_summary*' => Http::sequence()->push(['errors' => [['message' => 'Insufficient permissions']]], 403)->push(['total' => 0])]);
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
