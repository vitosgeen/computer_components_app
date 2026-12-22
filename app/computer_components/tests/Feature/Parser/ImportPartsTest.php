<?php

namespace Tests\Feature\Parser;

use App\Models\Cpu;
use App\Models\Memory;
use App\Models\Motherboard;
use App\Models\StorageDevice;
use App\Services\Parser\ParserApi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ImportPartsTest extends TestCase
{
    use RefreshDatabase;

    /** The parser's tables; tests change them between imports. */
    private array $tables;

    private ?int $totalAfterFirstPage = null;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.parser' => ['url' => 'http://parser.test', 'username' => 'u', 'password' => 'p']]);
        $this->tables = [
            'motherboard-list' => [$this->board(10, 'A'), $this->board(20, 'B')],
            'cpus' => [$this->cpu(5, '9800X3D'), $this->cpu(6, '9600X')],
            'memories' => [['id' => 7, 'key' => 'V|P|2X16GB', 'vendor' => 'V', 'part_number' => 'P', 'size' => '2x16GB',
                'modules' => 2, 'module_gb' => 16, 'total_gb' => 32, 'type' => 'DDR5', 'speed' => '6000', 'ss_ds' => null,
                'chip' => null, 'timing' => null, 'voltage' => null, 'xmp_expo' => null, 'created_at' => 'x', 'updated_at' => 'x']],
            'storage-devices' => [['id' => 8, 'key' => 'V|S', 'vendor' => 'V', 'model' => 'S', 'type' => 'M.2', 'interface' => null,
                'size' => '1TB', 'created_at' => 'x', 'updated_at' => 'x']],
            'motherboard-cpu' => [
                ['mb_item_id' => 10, 'cpu_id' => 5, 'stepping' => 'B0', 'bios' => 'F3', 'note' => null],
                ['mb_item_id' => 10, 'cpu_id' => 6, 'stepping' => null, 'bios' => null, 'note' => null],
                ['mb_item_id' => 20, 'cpu_id' => 5, 'stepping' => null, 'bios' => null, 'note' => null],
            ],
            'motherboard-memory' => [['mb_item_id' => 10, 'memory_id' => 7, 'run_speed' => '5600', 'dimm' => '1,2', 'note' => null]],
            'motherboard-storage-device' => [['mb_item_id' => 20, 'storage_device_id' => 8]],
        ];
        Http::preventStrayRequests();
        Http::fake(function (Request $request) {
            if (str_ends_with($request->url(), '/login')) {
                return Http::response(['access_token' => 'token']);
            }
            if (! $request->hasHeader('Authorization', 'Bearer token')) {
                return Http::response([], 401);
            }
            $rows = $this->tables[basename(parse_url($request->url(), PHP_URL_PATH))];
            $offset = (int) $request['offset'];

            return Http::response([
                'data' => array_slice($rows, $offset, (int) $request['limit']),
                'total' => $offset > 0 && $this->totalAfterFirstPage !== null ? $this->totalAfterFirstPage : count($rows),
            ]);
        });
    }

    public function test_it_imports_parts_with_their_links(): void
    {
        $this->artisan('app:import-parts')->assertSuccessful();

        $board = Motherboard::firstWhere('title', 'A');
        $this->assertSame('ASUS', $board->manufacturer->name);
        $this->assertSame('AM5', $board->socket);
        $this->assertSame(['9600X', '9800X3D'], $board->cpus->pluck('model')->sort()->values()->all());
        $this->assertSame('F3', $board->cpus->firstWhere('model', '9800X3D')->pivot->bios);
        $this->assertSame('5600', $board->memories->first()->pivot->run_speed);
        $this->assertEquals(1, $board->memories->first()->boards_count);
        $this->assertSame('S', Motherboard::firstWhere('title', 'B')->storageDevices->first()->model);
        $this->assertSame(['A', 'B'], Cpu::firstWhere('model', '9800X3D')->motherboards->pluck('title')->sort()->values()->all());
    }

    public function test_a_second_import_keeps_ids_and_removes_what_the_parser_no_longer_has(): void
    {
        $this->artisan('app:import-parts')->assertSuccessful();
        $boardId = Motherboard::firstWhere('title', 'A')->id;
        $cpuId = Cpu::firstWhere('model', '9800X3D')->id;

        // the parser was rebuilt: other ids, one CPU gone, board B gone, board A renamed and without memory
        $board = $this->board(99, 'A2');
        $board['link'] = 'https://x.test/A';
        $this->tables['motherboard-list'] = [$board];
        $this->tables['cpus'] = [$this->cpu(55, '9800X3D')];
        $this->tables['motherboard-cpu'] = [['mb_item_id' => 99, 'cpu_id' => 55, 'stepping' => null, 'bios' => 'F4', 'note' => null]];
        $this->tables['motherboard-memory'] = [];
        $this->tables['motherboard-storage-device'] = [];
        $this->artisan('app:import-parts')->assertSuccessful();

        $this->assertSame([$boardId => 'A2'], Motherboard::pluck('title', 'id')->all());
        $this->assertSame([$cpuId => '9800X3D'], Cpu::pluck('model', 'id')->all());
        $this->assertSame('F4', Motherboard::first()->cpus->first()->pivot->bios);
        $this->assertSame([1, 0, 0], [DB::table('cpu_motherboard')->count(), DB::table('memory_motherboard')->count(),
            DB::table('motherboard_storage_device')->count()]);
        $this->assertSame([1, 1], [Memory::count(), StorageDevice::count()]);
    }

    public function test_links_of_a_motherboard_split_between_pages_are_all_kept(): void
    {
        $n = ParserApi::PAGE + 5;
        $this->tables['cpus'] = array_map(fn ($i) => $this->cpu($i, "M$i"), range(1, $n));
        $this->tables['motherboard-cpu'] = array_map(
            fn ($i) => ['mb_item_id' => 10, 'cpu_id' => $i, 'stepping' => null, 'bios' => null, 'note' => null], range(1, $n));

        $this->artisan('app:import-parts')->assertSuccessful();

        $this->assertSame($n, Motherboard::firstWhere('title', 'A')->cpus()->count());
    }

    public function test_it_deletes_nothing_when_a_table_changes_during_the_import_or_is_empty(): void
    {
        $this->artisan('app:import-parts')->assertSuccessful();

        $cpus = $this->tables['cpus'];
        $this->tables['cpus'] = array_map(fn ($i) => $this->cpu($i, "M$i"), range(1, ParserApi::PAGE + 5));
        $this->totalAfterFirstPage = ParserApi::PAGE + 4;
        $this->artisan('app:import-parts')->assertFailed();
        $this->assertNotNull(Cpu::firstWhere('model', '9800X3D'));

        $this->tables['cpus'] = $cpus;
        $this->tables['motherboard-list'] = [];
        $this->artisan('app:import-parts')->assertFailed();
        $this->assertSame(2, Motherboard::count());
    }

    private function board(int $id, string $name): array
    {
        return ['id' => $id, 'manufacturer' => 'ASUS', 'platform' => 'AMD', 'name' => $name, 'model' => $name, 'socket' => 'AM5',
            'chipset' => 'B650', 'form_factor' => 'ATX', 'memory_type' => 'DDR5', 'memory_slots' => 4, 'max_memory_gb' => 256,
            'image' => null, 'link' => "https://x.test/$name", 'price' => null, 'created_at' => 'x', 'updated_at' => 'x'];
    }

    private function cpu(int $id, string $model): array
    {
        return ['id' => $id, 'key' => "AMD|$model", 'brand' => 'AMD', 'series' => 'Ryzen', 'model' => $model, 'name' => "Ryzen $model",
            'socket' => 'AM5', 'cores' => 8, 'frequency' => '4.7GHz', 'tdp' => '120W', 'l2' => null, 'l3' => '96MB',
            'created_at' => 'x', 'updated_at' => 'x'];
    }
}
