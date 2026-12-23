<?php

namespace App\Services\Builder;

use App\Models\Cooler;
use App\Models\Cpu;
use App\Models\GraphicsCard;
use App\Models\Memory;
use App\Models\Motherboard;
use App\Models\PcCase;
use App\Models\PowerSupply;
use App\Models\StorageDevice;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The parts offered for a slot of a build: those that go with what is already chosen.
 * forSlot() gives ['parts' => a page of them, 'options' => values to filter by, by filter name,
 * 'filters' and 'sort' => those that were applied,
 * 'otherCpu' => how many modules of the board's list were tested only with other processors, 'allOtherCpu' => whether all were,
 * 'otherBoards' => how many boards may take the chosen memory and drive, but do not list them,
 * 'misfits' => how many coolers, graphics cards, power supplies or cases do not go with the build or are not confirmed].
 */
class PartsCatalog
{
    private const PER_PAGE = 30;

    public const NAMES = ['cpu' => 'Processor', 'board' => 'Motherboard', 'memory' => 'Memory', 'storage' => 'Storage',
        'cooler' => 'Cooler', 'gpu' => 'Graphics card', 'psu' => 'Power supply', 'case' => 'Case'];

    /** Filters by slot: name in the URL => column. */
    public const FILTERS = [
        'cpu' => ['brand' => 'cpus.brand', 'socket' => 'cpus.socket'],
        'board' => ['maker' => 'motherboards.manufacturer_id', 'socket' => 'motherboards.socket', 'chipset' => 'motherboards.chipset',
            'form' => 'motherboards.form_factor', 'ram' => 'motherboards.memory_type'],
        'memory' => ['type' => 'memories.type', 'vendor' => 'memories.vendor', 'capacity' => 'memories.total_gb', 'modules' => 'memories.modules'],
        'storage' => ['vendor' => 'storage_devices.vendor', 'type' => 'storage_devices.type'],
        'cooler' => ['type' => 'coolers.cooler_type', 'radiator' => 'coolers.radiator_mm', 'socket' => 'coolers.sockets', 'maker' => 'coolers.manufacturer_id'],
        'gpu' => ['brand' => 'graphics_cards.brand', 'chip' => 'graphics_cards.gpu', 'maker' => 'graphics_cards.manufacturer_id',
            'vram' => 'graphics_cards.memory_gb'],
        'psu' => ['watts' => 'power_supplies.watts', 'efficiency' => 'power_supplies.efficiency', 'maker' => 'power_supplies.manufacturer_id',
            'format' => 'power_supplies.form_factor'],
        'case' => ['fits' => 'pc_cases.motherboards', 'maker' => 'pc_cases.manufacturer_id', 'type' => 'pc_cases.case_type'],
    ];

    /** Columns with several values: "ATX, Micro-ATX, Mini-ITX". */
    private const LISTED = ['pc_cases.motherboards', 'coolers.sockets'];

    /** Sizes of motherboards to choose a case by, the largest first. */
    private const BOARD_SIZES = ['E-ATX', 'ATX', 'Micro-ATX', 'Mini-ITX'];

    /** Manufacturers' lists: table and id of the part. */
    private const LISTS = [
        'cpu' => ['cpu_motherboard', 'cpu_id'],
        'memory' => ['memory_motherboard', 'memory_id'],
        'storage' => ['motherboard_storage_device', 'storage_device_id'],
    ];

    private const SEARCH = [
        'cpu' => ['cpus.name', 'cpus.model'],
        'board' => ['motherboards.title', 'motherboards.model'],
        'memory' => ['memories.vendor', 'memories.part_number'],
        'storage' => ['storage_devices.vendor', 'storage_devices.model'],
        'cooler' => ['coolers.name', 'coolers.model'],
        'gpu' => ['graphics_cards.name', 'graphics_cards.model', 'graphics_cards.gpu'],
        'psu' => ['power_supplies.name', 'power_supplies.model'],
        'case' => ['pc_cases.name', 'pc_cases.model'],
    ];

    /**
     * What the tables can be sorted by: name in the URL => [the first direction, SQL expressions].
     * Numbers are written with units ("3.7GHz", "2500Mhz", "45-65W"): adding 0 takes the number at the start,
     * and gives 0 for a text without one, which then counts as no value.
     * The BIOS version is left out: each manufacturer numbers them its own way.
     */
    public const SORTS = [
        'cpu' => [
            'name' => ['asc', ['cpus.name']],
            'socket' => ['asc', ['cpus.socket']],
            'cores' => ['desc', ['cpus.cores']],
            'clock' => ['desc', ["nullif(cpus.frequency + 0, 0) / case when cpus.frequency like '%mhz%' then 1000.0 else 1 end"]],
            'power' => ['asc', ['nullif(cpus.tdp + 0, 0)']],
            'boards' => ['desc', ['b.boards_count']],
        ],
        'board' => [
            'name' => ['asc', ['(select m.name from manufacturers m where m.id = motherboards.manufacturer_id)', 'motherboards.title']],
            'socket' => ['asc', ['motherboards.socket']],
            'chipset' => ['asc', ['motherboards.chipset']],
            'form' => ['asc', ['motherboards.form_factor']],
            'ram' => ['desc', ['motherboards.memory_type', 'motherboards.memory_slots']],
        ],
        'memory' => [
            'name' => ['asc', ['memories.vendor', 'memories.part_number']],
            'size' => ['desc', ['memories.total_gb', 'memories.modules']],
            'type' => ['desc', ['memories.type']],
            'speed' => ['desc', ['nullif(memories.speed + 0, 0)']], // or the speed tested on the board, see sort()
            'boards' => ['desc', ['memories.boards_count']],
            'timing' => ['asc', ["nullif(replace(replace(upper(memories.timing), 'C', ''), 'L', '') + 0, 0)", 'memories.timing']],
        ],
        'storage' => [
            'name' => ['asc', ['storage_devices.vendor', 'storage_devices.model']],
            'type' => ['asc', ['storage_devices.type']],
            'boards' => ['desc', ['storage_devices.boards_count']],
            'interface' => ['asc', ["nullif(storage_devices.interface, 'N/A')"]],
            'size' => ['desc', ["nullif(storage_devices.size + 0, 0) * case when storage_devices.size like '%T%' then 1000 else 1 end"]],
        ],
        'cooler' => [
            'name' => ['asc', ['(select m.name from manufacturers m where m.id = coolers.manufacturer_id)', 'coolers.name']],
            'type' => ['asc', ['coolers.cooler_type']],
            'size' => ['desc', ['coolers.radiator_mm', 'coolers.height_mm']],
            'fans' => ['desc', ['coolers.fans']],
            'noise' => ['asc', ['coolers.noise_db']],
        ],
        'gpu' => [
            'name' => ['asc', ['(select m.name from manufacturers m where m.id = graphics_cards.manufacturer_id)', 'graphics_cards.name']],
            'chip' => ['asc', ['graphics_cards.gpu']],
            'vram' => ['desc', ['graphics_cards.memory_gb']],
            'length' => ['asc', ['graphics_cards.length_mm']],
            'thickness' => ['asc', ['graphics_cards.thickness_mm']],
            'psu' => ['asc', ['graphics_cards.psu_w']],
        ],
        'psu' => [
            'name' => ['asc', ['(select m.name from manufacturers m where m.id = power_supplies.manufacturer_id)', 'power_supplies.name']],
            'watts' => ['asc', ['power_supplies.watts']],
            'efficiency' => ['desc', ["case power_supplies.efficiency when 'Titanium' then 6 when 'Platinum' then 5 when 'Gold' then 4 when 'Silver' then 3 when 'Bronze' then 2 when 'Standard' then 1 end"]],
            'format' => ['asc', ['power_supplies.form_factor']],
            'length' => ['asc', ['power_supplies.length_mm']],
        ],
        'case' => [
            'name' => ['asc', ['(select m.name from manufacturers m where m.id = pc_cases.manufacturer_id)', 'pc_cases.name']],
            // the largest size is stored first
            'fits' => ['desc', ["case when pc_cases.motherboards like 'E-ATX%' then 4 when pc_cases.motherboards like 'ATX%' then 3 when pc_cases.motherboards like 'Micro-ATX%' then 2 when pc_cases.motherboards is not null then 1 end"]],
            'length' => ['desc', ['pc_cases.max_gpu_mm']],
            'cooler' => ['desc', ['pc_cases.max_cooler_mm']],
            'radiator' => ['desc', ['pc_cases.max_radiator_mm']],
        ],
    ];

    /**
     * @param  array<string, string>  $filters
     * @param  string  $sort  a name from SORTS, with a minus for the descending order
     * @param  ?int  $page  the one in the URL if not given
     */
    public function forSlot(string $slot, Build $build, array $filters, bool $showAll = false, string $sort = '', ?int $page = null): array
    {
        $query = $this->query($slot, $build, $showAll);
        [$otherCpu, $allOtherCpu] = $slot === 'memory' ? $this->setAsideOtherCpu($query, $build, $showAll) : [0, false];
        $otherBoards = $slot === 'board' && ($build->memory || $build->storage)
            ? $this->boards($build, true)->count() - $this->boards($build, false)->count() : 0;
        $misfits = $this->setAsideMisfits($query, $slot, $build, $showAll);
        $options = [];
        foreach (self::FILTERS[$slot] as $name => $column) {
            $options[$name] = $this->options($query, $name, $column);
            if (($filters[$name] ?? '') === '') {
                continue;
            }
            // each filter narrows the next ones; a value left from another choice (an AMD socket after Intel is chosen) is dropped
            $value = $options[$name]->keys()->first(fn ($key) => mb_strtolower((string) $key) === mb_strtolower($filters[$name]));
            if ($value === null) {
                unset($filters[$name]);
            } else {
                $filters[$name] = (string) $value;
                self::narrow($query, $column, $value);
            }
        }
        $this->search($query, self::SEARCH[$slot], $filters['q'] ?? '');

        if (! isset(self::SORTS[$slot][preg_replace('/^-/', '', $sort)])) {
            $sort = '';
        }
        $this->sort($query, $slot, $sort);

        return ['parts' => $this->page($slot, $query, $build, $page), 'otherBoards' => $otherBoards, 'misfits' => $misfits, 'sort' => $sort, 'options' => $options, 'filters' => $filters, 'otherCpu' => $otherCpu, 'allOtherCpu' => $allOtherCpu];
    }

    /** The parts that go with the build; for an empty one, all that some board lists, and all boards. */
    public function query(string $slot, Build $build, bool $showAll = false): Builder
    {
        return match ($slot) {
            'cpu' => $this->cpus($build),
            'board' => $this->boards($build, $showAll),
            'memory' => $this->memories($build),
            'storage' => $this->storage($build),
            'cooler' => Cooler::pickable()->with('manufacturer'),
            'gpu' => GraphicsCard::pickable()->with('manufacturer'),
            'psu' => PowerSupply::pickable()->with('manufacturer'),
            'case' => PcCase::pickable()->with('manufacturer'),
        };
    }

    /** @return array<string, string> headings of the table after the name, by their names in SORTS */
    public static function columns(string $slot, Build $build): array
    {
        return match ($slot) {
            'cpu' => ['socket' => 'Socket', 'cores' => 'Cores', 'clock' => 'Base clock', 'power' => 'Power', 'boards' => 'Boards'],
            'board' => ['socket' => 'Socket', 'chipset' => 'Chipset', 'form' => 'Size', 'ram' => 'Memory'] + ($build->cpu ? ['bios' => 'BIOS from'] : []),
            'memory' => ['size' => 'Size', 'type' => 'Type', 'speed' => 'Speed', 'timing' => 'Timings'] + ($build->startsWith('memory') ? ['boards' => 'Boards'] : []),
            'storage' => ['type' => 'Type', 'interface' => 'Interface', 'size' => 'Capacity'] + ($build->startsWith('storage') ? ['boards' => 'Boards'] : []),
            'cooler' => ['type' => 'Type', 'size' => 'Size', 'fans' => 'Fans', 'noise' => 'Noise'],
            'gpu' => ['chip' => 'Chip', 'vram' => 'Memory', 'length' => 'Length', 'thickness' => 'Thickness', 'psu' => 'Power supply'],
            'psu' => ['watts' => 'Power', 'efficiency' => '80 PLUS', 'format' => 'Format', 'length' => 'Length', 'plugs' => 'For graphics cards'],
            'case' => ['fits' => 'Motherboard', 'length' => 'Graphics card', 'cooler' => 'Cooler', 'radiator' => 'Radiator'],
            default => [],
        };
    }

    /**
     * Leaves out memory tested only with processors of other series, unless all is asked for or nothing else is left.
     *
     * @return array{int, bool} how many such modules the list has and whether it has only them
     */
    private function setAsideOtherCpu(Builder $query, Build $build, bool $all): array
    {
        $notes = $build->otherCpuNotes();
        if (! $notes) {
            return [0, false];
        }
        $others = $query->clone()->whereIn('l.note', $notes)->count();
        $only = $others > 0 && $others === $query->clone()->count();
        if (! $all && ! $only) {
            $query->where(fn (Builder $query) => $query->whereNull('l.note')->orWhereNotIn('l.note', $notes));
        }

        return [$others, $only];
    }

    /**
     * Leaves out the coolers, graphics cards, power supplies or cases that do not go with the build, unless all are asked for.
     * If none is sure to fit, because a chosen part does not state its size, those that may fit are left.
     *
     * @return int how many are left out, or would be
     */
    private function setAsideMisfits(Builder $query, string $slot, Build $build, bool $all): int
    {
        if (! Fit::limiting($build, $slot)) {
            return 0;
        }
        $byStatus = $query->clone()->setEagerLoads([])->get()->groupBy(fn (Model $part) => Fit::status($build->with($slot, $part), $slot));
        $fit = $byStatus[Fit::FITS] ?? $byStatus[Fit::UNKNOWN] ?? new Models;
        if (! $all) {
            $query->whereIntegerInRaw($query->getModel()->getQualifiedKeyName(), $fit->modelKeys());
        }

        return $byStatus->flatten(1)->count() - $fit->count();
    }

    /**
     * For a board without a processor list: the processors listed for other boards with its socket and chipset.
     * The socket alone is not enough: LGA1151 boards take either the 6th and 7th or the 8th and 9th generation.
     */
    public static function likelyCpus(Motherboard $board): Builder
    {
        $links = fn () => DB::table('cpu_motherboard as l')->join('motherboards as o', 'o.id', '=', 'l.motherboard_id')
            ->whereIn('o.id', Motherboard::pickable()->select('motherboards.id'))->where('o.socket', $board->socket);

        return Cpu::query()->whereIn('cpus.id', $links()
            ->when(self::chipsetHasCpus($board), fn ($query) => $query->where('o.chipset', $board->chipset))->select('l.cpu_id'));
    }

    /** Whether some offered board with the socket and the chipset of this one has a processor list. */
    public static function chipsetHasCpus(Motherboard $board): bool
    {
        return $board->chipset !== null
            && Motherboard::pickable()->where('socket', $board->socket)->where('chipset', $board->chipset)->has('cpus')->exists();
    }

    private function cpus(Build $build): Builder
    {
        $onlyLikely = $build->board !== null && ! $build->hasCpuList();
        $boards = DB::table('cpu_motherboard')->whereIn('motherboard_id', $build->board ? Motherboard::pickable()->select('motherboards.id') : $this->boardsListing($build, 'cpu'))
            ->when($build->board && ! $onlyLikely, fn ($query) => $query->where('motherboard_id', $build->board->id))
            ->groupBy('cpu_id')->select('cpu_id')->selectRaw('count(*) as boards_count');

        $query = ($onlyLikely ? self::likelyCpus($build->board) : Cpu::query())->joinSub($boards, 'b', 'b.cpu_id', '=', 'cpus.id');

        // a chosen board already tells the socket
        return $build->board ? $query : $this->forCooler($query, 'cpus.socket', $build);
    }

    /** Leaves out the processors or motherboards whose socket the chosen cooler does not fit. */
    private function forCooler(Builder $query, string $column, Build $build): Builder
    {
        if ($build->cooler) {
            $wrong = $query->getModel()->newQuery()->whereNotNull($column)->distinct()->pluck($column)
                ->filter(fn (string $socket) => Fit::socketFits($socket, $build->cooler) === Build::MISMATCH);
            $query->where(fn (Builder $query) => $query->whereNull($column)->orWhereNotIn($column, $wrong));
        }

        return $query;
    }

    /** Ids of the boards that list every chosen part, but the one in the given slot. */
    private function boardsListing(Build $build, string $except): Builder
    {
        $query = Motherboard::pickable()->select('motherboards.id');
        foreach (self::LISTS as $slot => [$table, $id]) {
            $part = $slot === $except ? null : $build->$slot;
            if ($part && $build->isListed($slot)) { // a part that no board lists would leave nothing to choose
                $query->whereIn('motherboards.id', DB::table($table)->where($id, $part->id)->select('motherboard_id'));
            }
        }

        return $query;
    }

    /**
     * The boards that list the chosen processor, memory and drive. With $showAll memory and drives need not be listed,
     * but memory has to be of the board's type and have a slot for each module. Boards too large for the chosen case are never offered,
     * nor, before a processor is chosen, those whose socket the chosen cooler does not fit.
     */
    private function boards(Build $build, bool $showAll): Builder
    {
        $query = Motherboard::pickable()->with('manufacturer')->when($build->cpu, fn (Builder $query) => $query
            ->join('cpu_motherboard as l', fn ($join) => $join->on('l.motherboard_id', '=', 'motherboards.id')->where('l.cpu_id', $build->cpu->id)));
        foreach (['memory', 'storage'] as $slot) {
            if ($build->$slot) {
                [$table, $id] = self::LISTS[$slot];
                $query->join("$table as listed_$slot", fn ($join) => $join->on("listed_$slot.motherboard_id", '=', 'motherboards.id')
                    ->where("listed_$slot.$id", $build->$slot->id), type: $showAll ? 'left' : 'inner');
            }
        }
        if ($showAll && $build->memory) {
            $query->where(fn (Builder $query) => $query->whereNotNull('listed_memory.memory_id')->when($build->memory->type, fn ($query, $type) => $query->orWhere(fn (Builder $query) => $query
                ->where('motherboards.memory_type', 'like', "%$type%")
                ->where(fn ($query) => $query->whereNull('motherboards.memory_slots')
                    ->orWhere('motherboards.memory_slots', '>=', $build->memory->modules ?? 1)))));
        }
        if ($build->case) {
            $large = Motherboard::whereNotNull('form_factor')->distinct()->pluck('form_factor')
                ->filter(fn (string $size) => Fit::boardSize($size, $build->case) === Build::MISMATCH);
            $query->where(fn (Builder $query) => $query->whereNull('motherboards.form_factor')->orWhereNotIn('motherboards.form_factor', $large));
        }

        return $build->cpu ? $query : $this->forCooler($query, 'motherboards.socket', $build);
    }

    /** Memory or drives to start a build with: those on the lists of the boards that take the other chosen parts. */
    private function partsWithoutBoard(string $slot, Build $build): Builder
    {
        $query = $slot === 'memory' ? Memory::query() : StorageDevice::query();
        if ($build->partNames($slot) === '') {
            return $query->where('boards_count', '>', 0);
        }
        [$table, $id] = self::LISTS[$slot];

        // the ids are read once: the page needs several queries and each would go through the links again
        return $query->whereIntegerInRaw($query->getModel()->getQualifiedKeyName(),
            DB::table($table)->whereIn('motherboard_id', $this->boardsListing($build, $slot))->distinct()->pluck($id));
    }

    /** The board's memory list; without one, any memory of the board's type that has slots enough. */
    private function memories(Build $build): Builder
    {
        if ($build->board === null) {
            return $this->partsWithoutBoard('memory', $build);
        }
        $types = $build->memoryTypes();
        if ($build->hasMemoryList()) {
            return Memory::query()
                ->join('memory_motherboard as l', fn ($join) => $join->on('l.memory_id', '=', 'memories.id')->where('l.motherboard_id', $build->board->id))
                ->when($types, fn (Builder $query) => $query->where(
                    fn (Builder $query) => $query->whereIn('memories.type', $types)->orWhereNull('memories.type')));
        }

        return Memory::query()->whereIn('memories.type', $types)
            ->when($build->board?->memory_slots, fn (Builder $query, int $slots) => $query->where('memories.modules', '<=', $slots));
    }

    /** The board's storage list; without one, SATA drives, which any board takes (it may have no M.2 slot). */
    private function storage(Build $build): Builder
    {
        if ($build->board === null) {
            return $this->partsWithoutBoard('storage', $build);
        }
        if ($build->hasStorageList()) {
            return StorageDevice::query()->join('motherboard_storage_device as l',
                fn ($join) => $join->on('l.storage_device_id', '=', 'storage_devices.id')->where('l.motherboard_id', $build->board->id));
        }

        return StorageDevice::query()->where('storage_devices.type', 'not like', 'M.2%')->where(fn (Builder $query) => $query
            ->where('storage_devices.type', 'like', '%SATA%')->orWhere('storage_devices.interface', 'like', '%SATA%'));
    }

    /** Leaves the parts with the value of a filter. */
    public static function narrow(Builder $query, string $column, string|int $value): void
    {
        ! in_array($column, self::LISTED, true) ? $query->where($column, $value) : $query->where(fn (Builder $query) => $query->where($column, $value)
            ->orWhere($column, 'like', "$value, %")->orWhere($column, 'like', "%, $value, %")->orWhere($column, 'like', "%, $value"));
    }

    private function options(Builder $query, string $name, string $column): Collection
    {
        $query = $query->clone()->setEagerLoads([])->whereNotNull($column)->distinct();
        if ($name === 'maker') {
            return $query->join('manufacturers as m', 'm.id', '=', $column)->orderBy('m.name')->pluck('m.name', 'm.id');
        }
        $values = $query->toBase()->orderBy($column)->pluck($column);
        if ($name === 'fits') {
            $values = collect(self::BOARD_SIZES)->intersect($values->flatMap(fn ($sizes) => explode(', ', $sizes)));
        }
        if ($column === 'coolers.sockets') {
            // those of the processors here, not every old one
            $values = $values->flatMap(fn ($sockets) => explode(', ', $sockets))->unique()->intersect(Cpu::whereNotNull('socket')->distinct()->pluck('socket'))->sort(SORT_NATURAL);
        }
        if ($name === 'vram') {
            $values = $values->map(fn ($gb) => (string) (float) $gb); // "16", not "16.00"
        }

        // "Team" and "TEAM" are one value for the database's comparison
        return $values->unique(fn ($value) => mb_strtolower((string) $value))->mapWithKeys(fn ($value) => [$value => $value]);
    }

    private function search(Builder $query, array $columns, string $text): void
    {
        foreach (preg_split('/[\s-]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word).'%';
            $query->where(function (Builder $query) use ($columns, $like) {
                foreach ($columns as $column) {
                    $query->orWhereRaw("$column like ? escape '!'", [$like]);
                }
            });
        }
    }

    /** Parts without the value go last in both directions; equal ones keep the usual order, see page(). */
    private function sort(Builder $query, string $slot, string $sort): void
    {
        $name = ltrim($sort, '-');
        $expressions = self::SORTS[$slot][$name][1] ?? [];
        if ($slot === 'memory' && $name === 'speed' && $query->getQuery()->joins) {
            $expressions = ['coalesce(nullif(l.run_speed + 0, 0), nullif(memories.speed + 0, 0))'];
        }
        foreach ($expressions as $expression) {
            $query->orderByRaw("$expression is null")->orderByRaw($expression.($sort === $name ? ' asc' : ' desc'));
        }
    }

    private function page(string $slot, Builder $query, Build $build, ?int $page): LengthAwarePaginator
    {
        if ($build->$slot && ! $query->getQuery()->orders) { // the chosen part is seen at once
            $query->orderByRaw($query->getModel()->getQualifiedKeyName().' = ? desc', [$build->$slot->id]);
        }
        $tables = collect($query->getQuery()->joins)->pluck('table');
        $linked = $tables->contains(fn ($table) => is_string($table) && str_ends_with($table, ' as l'));
        if ($slot === 'board') {
            foreach ($tables->filter(fn ($table) => str_contains($table, ' as listed_')) as $table) {
                $list = Str::after($table, ' as ');
                $query->addSelect("$list.motherboard_id as $list")->orderByRaw("$list.motherboard_id is null");
            }
        } elseif ($build->board === null && in_array($slot, ['memory', 'storage'], true)) {
            $query->orderByDesc('boards_count');
        }
        if ($slot === 'board' && $build->case && ($order = Fit::largestFirst('motherboards.form_factor', $build->case))) {
            $query->orderByRaw($order);
        }
        match ($slot) {
            'cpu' => $query->select('cpus.*', 'b.boards_count')->orderByDesc('b.boards_count')->orderBy('cpus.name'),
            'board' => $query->addSelect('motherboards.*')->when($linked, fn ($query) => $query->addSelect('l.bios', 'l.note'))
                ->orderByDesc('motherboards.memory_type')->orderByDesc('motherboards.chipset')->orderBy('motherboards.title'),
            'memory' => $query->select('memories.*')->when($linked, fn ($query) => $query->addSelect('l.run_speed', 'l.note'))
                ->orderByRaw('cast(memories.speed as unsigned) desc')->orderBy('memories.vendor')->orderBy('memories.part_number'),
            'storage' => $query->select('storage_devices.*')->orderBy('storage_devices.vendor')->orderBy('storage_devices.model'),
            'cooler' => $query->select('coolers.*')->orderByDesc('coolers.radiator_mm')->orderByDesc('coolers.height_mm')->orderBy('coolers.name'),
            // the newest and the strongest first
            'gpu' => $query->select('graphics_cards.*')->orderByDesc('graphics_cards.bus')->orderByDesc('graphics_cards.memory_gb')
                ->orderByDesc('graphics_cards.psu_w')->orderBy('graphics_cards.name'),
            // enough for the chosen card comes first, not the strongest of all
            'psu' => $query->select('power_supplies.*')->orderBy('power_supplies.watts', $build->gpu ? 'asc' : 'desc')->orderBy('power_supplies.name'),
            // the roomiest first
            'case' => $query->select('pc_cases.*')->orderByDesc('pc_cases.max_radiator_mm')->orderByDesc('pc_cases.max_gpu_mm')->orderBy('pc_cases.name'),
        };

        return $query->orderBy($query->getModel()->getQualifiedKeyName())->paginate(self::PER_PAGE, page: $page)->withQueryString();
    }
}
