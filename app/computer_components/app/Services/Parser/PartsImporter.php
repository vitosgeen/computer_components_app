<?php

namespace App\Services\Parser;

use App\Models\Cpu;
use App\Models\Manufacturer;
use App\Models\Memory;
use App\Models\Motherboard;
use App\Models\StorageDevice;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Makes the parts and their links the same as the parser's. Rows are matched by link (motherboards) and key (parts),
 * so ids here stay the same between imports; what the parser no longer has is deleted.
 */
class PartsImporter
{
    private const PARTS = [
        'cpus' => [Cpu::class, ['key', 'brand', 'series', 'model', 'name', 'socket', 'cores', 'frequency', 'tdp', 'l2', 'l3']],
        'memories' => [Memory::class, ['key', 'vendor', 'part_number', 'size', 'modules', 'module_gb', 'total_gb', 'type',
            'speed', 'ss_ds', 'chip', 'timing', 'voltage', 'xmp_expo']],
        'storage-devices' => [StorageDevice::class, ['key', 'vendor', 'model', 'type', 'interface', 'size']],
    ];

    // API table => [table here, parts, id column of the part in the API and here, other columns]
    private const LINKS = [
        'motherboard-cpu' => ['cpu_motherboard', 'cpus', 'cpu_id', ['stepping', 'bios', 'note']],
        'motherboard-memory' => ['memory_motherboard', 'memories', 'memory_id', ['run_speed', 'dimm', 'note']],
        'motherboard-storage-device' => ['motherboard_storage_device', 'storage-devices', 'storage_device_id', []],
    ];

    /** @var array<string, array<int, int>> id in the parser => id here, by API table */
    private array $ids = [];

    public function __construct(private ParserApi $api) {}

    /**
     * @param  Closure(string, int): void  $report  called with the table and its number of rows when it is done
     */
    public function import(Closure $report): void
    {
        DB::disableQueryLog();
        $report('motherboards', $this->importMotherboards());
        foreach (self::PARTS as $table => [$model, $columns]) {
            $report($table, $this->importParts($table, $model, 'key', fn (array $row) => Arr::only($row, $columns)));
        }
        foreach (array_keys(self::LINKS) as $table) {
            $report($table, $this->importLinks($table));
        }
    }

    private function importMotherboards(): int
    {
        $manufacturers = [];

        return $this->importParts('motherboard-list', Motherboard::class, 'link', function (array $row) use (&$manufacturers) {
            $name = $row['manufacturer'];
            $manufacturers[$name] ??= Manufacturer::where('name', $name)->value('id')
                ?? Manufacturer::forceCreate(['name' => $name])->id;

            return [
                'manufacturer_id' => $manufacturers[$name],
                'title' => $row['name'],
                'orig_id' => $row['id'],
            ] + Arr::only($row, ['platform', 'model', 'socket', 'chipset', 'form_factor', 'memory_type', 'memory_slots',
                'max_memory_gb', 'image', 'link', 'price']);
        });
    }

    /**
     * @param  class-string<Model>  $model
     * @param  Closure(array): array  $toRow
     */
    private function importParts(string $table, string $model, string $key, Closure $toRow): int
    {
        $keys = []; // id in the parser => key
        foreach ($this->api->pages($table) as $page) {
            if ($page === []) {
                continue;
            }
            if (in_array('', array_map('strval', array_column($page, $key)), true)) {
                throw new RuntimeException("The parser has a row without $key in $table");
            }
            $rows = array_map($toRow, $page);
            $model::upsert($rows, [$key], array_values(array_diff(array_keys($rows[0]), [$key])));
            $keys += array_column($page, $key, 'id');
        }
        if ($keys === []) {
            throw new RuntimeException("The parser has no $table, nothing was deleted here");
        }

        $here = $model::query()->toBase()->pluck('id', $key)->all();
        $this->ids[$table] = array_map(fn ($value) => $here[$value], $keys);
        $gone = array_diff($here, $this->ids[$table]);
        foreach (array_chunk($gone, 1000) as $chunk) {
            $model::whereIn('id', $chunk)->delete();
        }

        return count($keys);
    }

    /** The API gives links ordered by motherboard, so they are replaced one motherboard at a time. */
    private function importLinks(string $apiTable): int
    {
        [$table, $parts, $partId, $columns] = self::LINKS[$apiTable];
        $boardIds = $this->ids['motherboard-list'];
        $partIds = $this->ids[$parts];
        $count = 0;
        $board = null;
        $rows = [];
        $done = [];
        foreach ($this->api->pages($apiTable) as $page) {
            foreach ($page as $link) {
                $id = $boardIds[$link['mb_item_id']] ?? null;
                $part = $partIds[$link[$partId]] ?? null;
                if ($id === null || $part === null) {
                    throw new RuntimeException("The parser's data changed during the import ($apiTable), run it again");
                }
                if ($id !== $board) {
                    $this->replaceLinks($table, $board, $rows);
                    $board = $id;
                    $rows = [];
                    $done[] = $id;
                }
                $rows[] = ['motherboard_id' => $id, $partId => $part] + Arr::only($link, $columns);
                $count++;
            }
        }
        $this->replaceLinks($table, $board, $rows);

        // motherboards that have no links any more
        foreach (array_chunk(array_diff($boardIds, $done), 1000) as $chunk) {
            DB::table($table)->whereIn('motherboard_id', $chunk)->delete();
        }

        return $count;
    }

    private function replaceLinks(string $table, ?int $motherboardId, array $rows): void
    {
        if ($motherboardId === null) {
            return;
        }
        DB::transaction(function () use ($table, $motherboardId, $rows) {
            DB::table($table)->where('motherboard_id', $motherboardId)->delete();
            foreach (array_chunk($rows, 2000) as $chunk) {
                DB::table($table)->insert($chunk);
            }
        });
    }
}
