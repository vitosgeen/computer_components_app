<?php

namespace Tests\Feature\Prices;

use App\Models\Cpu;
use App\Models\GraphicsCard;
use App\Models\Manufacturer;
use App\Models\Memory;
use App\Models\Motherboard;
use App\Models\Price;
use App\Models\StorageDevice;
use App\Services\Prices\PartMatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class ImportPricesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sleep::fake();
        Http::preventStrayRequests();
        config(['shops.bestbuy.key' => 'secret-key', 'shops.bestbuy.categories' => ['cpu' => 'cpus']]);
    }

    public function test_it_reads_all_pages_and_replaces_the_prices(): void
    {
        $cpu = $this->cpu('Ryzen 7 5800');
        $x3d = $this->cpu('Ryzen 7 5800X3D');
        $this->price($cpu->id, 'gone');
        Http::fakeSequence()
            ->push(['nextCursorMark' => 'two', 'products' => [
                $this->product(1, 'AMD - Ryzen 7 5800X3D 8-Core Processor', 300),
                $this->product(2, 'AMD - Ryzen 7 5800 8-Core Processor', 200, ['condition' => 'Refurbished']),
            ]])
            ->push(['nextCursorMark' => 'three', 'products' => [
                $this->product(3, 'AMD - Ryzen 7 5800 8-Core Processor', 210.5, ['onlineAvailability' => false, 'affiliateUrl' => 'https://a.test/3']),
                $this->product(4, 'AMD - Ryzen 9 9999', 900),
            ]])
            ->push(['nextCursorMark' => 'three', 'products' => []]);

        $this->artisan('app:import-prices')->assertSuccessful()
            ->expectsOutputToContain('3 products,    2 matched; 2 of our 2 parts');

        $this->assertSame([[$x3d->id, '1', '300.00', true, 'https://b.test/1'], [$cpu->id, '3', '210.50', false, 'https://a.test/3']],
            Price::orderBy('sku')->get()->map(fn ($p) => [$p->part_id, $p->sku, $p->price, $p->in_stock, $p->url])->all());
        Http::assertSent(fn ($request) => str_contains(urldecode($request->url()), 'products(categoryPath.id=cpus)') && $request['cursorMark'] === 'two');
    }

    public function test_a_dry_run_saves_nothing(): void
    {
        $this->cpu('Ryzen 7 5800');
        Http::fake(['*' => Http::response(['products' => [$this->product(1, 'AMD - Ryzen 7 5800', 200)]])]);
        $this->artisan('app:import-prices --dry-run --show=5')->assertSuccessful()->expectsOutputToContain('matched: AMD - Ryzen 7 5800');
        $this->assertSame(0, Price::count());
    }

    public function test_a_failure_keeps_fresh_prices_drops_old_ones_and_hides_the_key(): void
    {
        $this->price(1, 'fresh');
        $this->price(2, 'old', 73);
        $this->assertSame(['fresh'], Price::current()->pluck('sku')->all());
        Log::spy();
        foreach ([fn () => Http::response('no', 403), fn () => throw new ConnectionException('timeout for https://x?apiKey=secret-key')] as $answer) {
            Http::swap(new \Illuminate\Http\Client\Factory);
            Http::fake(['*' => $answer]);
            $this->artisan('app:import-prices')->assertFailed()->doesntExpectOutputToContain('secret-key');
        }
        $this->assertSame(['fresh'], Price::pluck('sku')->all());
        Log::shouldNotHaveReceived('error', fn ($message, $context = []) => str_contains($message.($context['exception'] ?? ''), 'secret-key'));
    }

    public function test_an_empty_category_or_no_key_changes_nothing(): void
    {
        $this->price(1, 'fresh');
        Http::fake(['*' => Http::response(['products' => []])]);
        $this->artisan('app:import-prices')->assertFailed();
        config(['shops.bestbuy.key' => null]);
        $this->artisan('app:import-prices')->assertFailed()->expectsOutputToContain('BESTBUY_API_KEY is not set');
        $this->assertSame(1, Price::count());
    }

    public function test_processors(): void
    {
        $this->cpu('Ryzen 5 5600');
        $x = $this->cpu('Ryzen 5 5600X');
        $ultra = $this->cpu('Core Ultra 7 265K', 'Intel');
        $find = $this->finder('cpu');
        $this->assertSame([$x->id], $find('AMD - Ryzen 5 5600X 6-core Desktop Processor', 'AMD'));
        $this->assertSame([], $find('AMD - Ryzen 5 5600 XT 6-core', 'AMD'));
        $this->assertSame([], $find('AMD - Ryzen 5 5600G', 'AMD'));
        $this->assertSame([], $find('AMD - Ryzen 5 5600X 3D 6-core', 'AMD'));
        $this->assertSame([], $find('AMD - Ryzen 5 5600X Desktop Processor and Motherboard Bundle', 'AMD'));
        $this->assertSame([$ultra->id], $find('Intel® Core™ Ultra 7 265K Desktop Processor', 'Intel'));
        $this->assertSame([], $find('Intel Core Ultra 7 265KF', 'Intel'));
    }

    public function test_boards_and_cards_are_not_taken_for_their_variants(): void
    {
        $maker = Manufacturer::forceCreate(['name' => 'GIGABYTE'])->id;
        $board = fn (string $title) => Motherboard::forceCreate(['manufacturer_id' => $maker, 'title' => $title, 'link' => $title, 'socket' => 'AM5'])->id;
        $elite = [$board('B650 AORUS ELITE (Rev. 1.0)'), $board('B650 AORUS ELITE (Rev. 1.2)')];
        $ax = $board('B650 AORUS ELITE AX');
        $find = $this->finder('board');
        $this->assertSame($elite, $find('GIGABYTE - B650 AORUS ELITE (Socket AM5) AMD B650 ATX', 'GIGABYTE'));
        $this->assertSame([$ax], $find('GIGABYTE - B650 AORUS ELITE AX (Socket AM5)', 'GIGABYTE'));
        $this->assertSame([], $find('GIGABYTE - B650 AORUS ELITE AX V2 (Socket AM5)', 'GIGABYTE'));
        $this->assertSame([], $find('MSI - B650 AORUS ELITE AX (Socket AM5)', 'MSI'));
        $this->assertSame([], $find('GIGABYTE - PRO B650 AORUS ELITE AX (Socket AM5)', 'GIGABYTE'));
        $ddr5 = Motherboard::forceCreate(['manufacturer_id' => $maker, 'title' => 'Z790 UD', 'link' => 'z', 'socket' => 'LGA1700', 'memory_type' => 'DDR5'])->id;
        $find = $this->finder('board');
        $this->assertSame([$ddr5], $find('GIGABYTE - Z790 UD (Socket LGA 1700) ATX DDR5', 'GIGABYTE'));
        $this->assertSame([], $find('GIGABYTE - Z790 UD DDR4 (Socket LGA 1700)', 'GIGABYTE'));

        $card = GraphicsCard::forceCreate(['manufacturer_id' => $maker, 'link' => 'c', 'name' => 'GeForce RTX™ 4070 GAMING OC 12G',
            'model' => 'GV-N4070GAMING OC-12GD', 'gpu' => 'RTX 4070', 'memory_gb' => 12, 'memory_type' => 'GDDR6X'])->id;
        $find = $this->finder('gpu');
        $this->assertSame([$card], $find('Anything', 'Gigabyte', 'GV-N4070GAMINGOC-12GD'));
        $this->assertSame([$card], $find('GIGABYTE - NVIDIA GeForce RTX 4070 GAMING OC 12G GDDR6X PCI Express', 'GIGABYTE'));
        foreach (['12G ICE', '12G GDDR6 PCI Express', '12G Black 16GB'] as $variant) {
            $this->assertSame([], $find("GIGABYTE - NVIDIA GeForce RTX 4070 GAMING OC $variant", 'GIGABYTE'));
        }
        GraphicsCard::forceCreate(['manufacturer_id' => $maker, 'link' => 'n', 'name' => 'No model', 'model' => null, 'gpu' => 'x']);
        $this->assertSame([], $this->finder('gpu')('Anything', 'GIGABYTE'));
    }

    public function test_memory_is_known_only_by_its_code(): void
    {
        $memory = fn (string $code) => Memory::forceCreate(['key' => $code, 'vendor' => 'Corsair', 'part_number' => $code])->id;
        $ids = [$memory('CMK32GX5M2B5600C36 ver 4.43.02'), $memory('CMK32GX5M2B5600C36')];
        $find = $this->finder('memory');
        $this->assertSame($ids, $find('CORSAIR - VENGEANCE 32GB', 'CORSAIR', 'CMK32GX5M2B5600C36'));
        $this->assertSame([], $find('CORSAIR - CMK32GX5M2B5600C36', 'CORSAIR', 'CMK32GX5M2B5600C36W'));
    }

    public function test_drives_are_known_by_the_code_inside_their_name(): void
    {
        $drive = fn (string $model) => StorageDevice::forceCreate(['key' => $model, 'vendor' => 'Seagate', 'model' => $model])->id;
        $one = $drive('FireCuda 520 LE-ZP1000GM3A012');
        $drive('SN850X 2TB');
        $matcher = new PartMatcher('storage');
        $this->assertSame([$one], $matcher->findInTitle('Seagate FireCuda 520 1TB ZP1000GM3A012 NVMe'));
        $this->assertSame([], $matcher->findInTitle('Seagate FireCuda SN850X 2TB'));
        $this->assertSame('seagate zp1000gm3a012', $matcher->searchWords($one));
    }

    private function finder(string $kind): \Closure
    {
        $matcher = new PartMatcher($kind);

        return fn (string $name, string $maker, string $model = '') => $matcher->find(compact('name', 'maker', 'model'));
    }

    private function cpu(string $name, string $brand = 'AMD'): Cpu
    {
        return Cpu::forceCreate(['key' => $name, 'brand' => $brand, 'model' => $name, 'name' => $name]);
    }

    private function price(int $part, string $sku, int $hoursAgo = 1): void
    {
        Price::create(['shop' => 'bestbuy', 'kind' => 'cpu', 'part_id' => $part, 'sku' => $sku, 'name' => 'x', 'price' => 1, 'url' => 'x',
            'in_stock' => true, 'checked_at' => now()->subHours($hoursAgo)]);
    }

    private function product(int $sku, string $name, float $price, array $more = []): array
    {
        return $more + ['sku' => $sku, 'name' => $name, 'manufacturer' => 'AMD', 'modelNumber' => "100-$sku", 'salePrice' => $price,
            'condition' => 'New', 'onlineAvailability' => true, 'url' => "https://b.test/$sku", 'affiliateUrl' => null];
    }
}
