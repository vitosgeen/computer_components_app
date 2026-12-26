<?php

namespace App\Services\Parser;

use App\Models\Cooler;
use App\Models\Cpu;
use App\Models\GraphicsCard;
use App\Models\Manufacturer;
use App\Models\Memory;
use App\Models\Motherboard;
use App\Models\PcCase;
use App\Models\PowerSupply;
use App\Models\StorageDevice;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Makes the parts and their links the same as the parser's. Rows are matched by link (what the manufacturer has a page
 * for: motherboards, graphics cards, power supplies, cases, coolers) and key (parts of the motherboards' lists), so ids here stay the same between imports; what the parser no longer has is deleted.
 */
class PartsImporter
{
    private const PARTS = [
        'cpus' => [Cpu::class, ['key', 'brand', 'series', 'model', 'name', 'socket', 'cores', 'frequency', 'tdp', 'l2', 'l3']],
        'memories' => [Memory::class, ['key', 'vendor', 'part_number', 'size', 'modules', 'module_gb', 'total_gb', 'type',
            'speed', 'ss_ds', 'chip', 'timing', 'voltage', 'xmp_expo']],
        'storage-devices' => [StorageDevice::class, ['key', 'vendor', 'model', 'type', 'interface', 'size']],
    ];

    // parts that have no links to motherboards; known by their page
    private const UNLINKED = [
        'graphics-cards' => [GraphicsCard::class, ['link', 'name', 'model', 'image', 'brand', 'gpu', 'memory_gb', 'memory_type', 'bus',
            'length_mm', 'width_mm', 'thickness_mm', 'radiator_mm', 'slots', 'tdp_w', 'psu_w', 'power_connectors']],
        'power-supplies' => [PowerSupply::class, ['link', 'name', 'model', 'image', 'watts', 'form_factor', 'atx_version', 'efficiency',
            'modular', 'length_mm', 'pcie_16pin', 'pcie_16pin_w', 'pcie_8pin', 'cpu_connectors', 'sata', 'molex']],
        'cases' => [PcCase::class, ['link', 'name', 'model', 'image', 'case_type', 'motherboards', 'max_gpu_mm', 'max_cooler_mm',
            'max_psu_mm', 'psu_form_factor', 'radiators', 'max_radiator_mm', 'expansion_slots', 'bays_35', 'size_mm']],
        'coolers' => [Cooler::class, ['link', 'name', 'model', 'image', 'cooler_type', 'sockets', 'radiator_mm', 'radiator_size_mm', 'height_mm',
            'fans', 'noise_db']],
    ];

    // API table => [table here, parts, id column of the part in the API and here, other columns]
    private const LINKS = [
        'motherboard-cpu' => ['cpu_motherboard', 'cpus', 'cpu_id', ['stepping', 'bios', 'note']],
        'motherboard-memory' => ['memory_motherboard', 'memories', 'memory_id', ['run_speed', 'dimm', 'note']],
        'motherboard-storage-device' => ['motherboard_storage_device', 'storage-devices', 'storage_device_id', []],
    ];

    /** @var array<string, array<int, int>> id in the parser => id here, by API table */
    private array $ids = [];

    /** @var array<string, int> id of a manufacturer by name */
    private array $manufacturers = [];

    public function __construct(private ParserApi $api) {}

    /**
     * @param  Closure(string, int): void  $report  called with the table and its number of rows when it is done
     * @param  bool  $boards  false: only graphics cards, power supplies, cases and coolers, which takes seconds
     */
    public function import(Closure $report, bool $boards = true): void
    {
        DB::disableQueryLog();
        // first, so that if one of them stops the import, the boards and their links are not left half done
        foreach (array_keys(self::UNLINKED) as $table) {
            $report($table, $this->importUnlinked($table));
        }
        if ($boards) {
            $this->importBoardsAndTheirParts($report);
        }
    }

    /** @param  Closure(string, int): void  $report */
    private function importBoardsAndTheirParts(Closure $report): void
    {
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
        return $this->importParts('motherboard-list', Motherboard::class, 'link', function (array $row) {
            return [
                'manufacturer_id' => $this->manufacturerId($row['manufacturer']),
                'title' => $row['name'],
                'orig_id' => $row['id'],
            ] + Arr::only($row, ['platform', 'model', 'socket', 'chipset', 'form_factor', 'memory_type', 'memory_slots',
                'max_memory_gb', 'image', 'link', 'price']);
        });
    }

    private function importUnlinked(string $table): int
    {
        [$model, $columns] = self::UNLINKED[$table];

        return $this->importParts($table, $model, 'link', function (array $row) use ($table, $columns) {
            if ($table === 'graphics-cards' && ChipName::contradicts($row['name'], $row['gpu'])) {
                // the page shows the specifications of another card; without them the card is not offered
                $row = array_fill_keys(ChipName::SPECS, null) + $row;
            }

            return ['manufacturer_id' => $this->manufacturerId($row['manufacturer'])] + Arr::only($row, $columns);
        });
    }

    private function manufacturerId(string $name): int
    {
        return $this->manufacturers[$name] ??= Manufacturer::where('name', $name)->value('id')
            ?? Manufacturer::forceCreate(['name' => $name])->id;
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
            // unlinked parts have no id in the parser, nothing refers to them
            $keys += isset(self::UNLINKED[$table]) ? array_column($page, $key, $key) : array_column($page, $key, 'id');
        }
        if ($keys === []) {
            throw new RuntimeException("The parser has no $table, nothing was deleted here");
        }

        if (isset(self::UNLINKED[$table])) {
            $this->refuseLostManufacturer($table, $model, $keys);
        }

        $here = $model::query()->toBase()->pluck('id', $key)->all();
        $this->ids[$table] = array_map(fn ($value) => $here[$value], $keys);
        $gone = array_diff($here, $this->ids[$table]);
        foreach (array_chunk($gone, 1000) as $chunk) {
            $model::whereIn('id', $chunk)->delete();
        }

        return count($keys);
    }

    /**
     * Each manufacturer's parts are in a file of their own in the parser. One without any means that the file is missing.
     *
     * @param  class-string<Model>  $model
     */
    private function refuseLostManufacturer(string $table, string $model, array $links): void
    {
        $lost = $model::query()->toBase()->pluck('manufacturer_id', 'link')->groupBy(fn ($id) => $id, true)
            ->filter(fn ($parts) => $parts->intersectByKeys($links)->isEmpty())->keys();
        if ($lost->isNotEmpty()) {
            $names = Manufacturer::whereIn('id', $lost)->pluck('name')->join(', ');
            throw new RuntimeException("The parser has no $table of $names, nothing was deleted here");
        }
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
