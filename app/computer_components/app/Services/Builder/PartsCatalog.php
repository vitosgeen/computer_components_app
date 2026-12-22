<?php

namespace App\Services\Builder;

use App\Models\Cpu;
use App\Models\Memory;
use App\Models\Motherboard;
use App\Models\StorageDevice;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The parts offered for a slot of a build: those that go with what is already chosen.
 * forSlot() gives ['parts' => a page of them, 'options' => values to filter by, by filter name,
 * 'filters' => the filters that were applied, 'otherCpu' => how many modules of the board's list were tested only with other processors, 'allOtherCpu' => whether all were].
 */
class PartsCatalog
{
    private const PER_PAGE = 30;

    /** Filters by slot: name in the URL => column. */
    public const FILTERS = [
        'cpu' => ['brand' => 'cpus.brand', 'socket' => 'cpus.socket'],
        'board' => ['maker' => 'motherboards.manufacturer_id', 'socket' => 'motherboards.socket', 'chipset' => 'motherboards.chipset',
            'form' => 'motherboards.form_factor', 'ram' => 'motherboards.memory_type'],
        'memory' => ['vendor' => 'memories.vendor', 'capacity' => 'memories.total_gb', 'modules' => 'memories.modules'],
        'storage' => ['vendor' => 'storage_devices.vendor', 'kind' => 'storage_devices.type'],
    ];

    private const SEARCH = [
        'cpu' => ['cpus.name', 'cpus.model'],
        'board' => ['motherboards.title', 'motherboards.model'],
        'memory' => ['memories.vendor', 'memories.part_number'],
        'storage' => ['storage_devices.vendor', 'storage_devices.model'],
    ];

    /** @param  array<string, string>  $filters */
    public function forSlot(string $slot, Build $build, array $filters, bool $showAll = false): array
    {
        $query = match ($slot) {
            'cpu' => $this->cpus($build),
            'board' => $this->boards($build),
            'memory' => $this->memories($build),
            'storage' => $this->storage($build),
        };
        [$otherCpu, $allOtherCpu] = $slot === 'memory' ? $this->setAsideOtherCpu($query, $build, $showAll) : [0, false];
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
                $query->where($column, $value);
            }
        }
        $this->search($query, self::SEARCH[$slot], $filters['q'] ?? '');

        return ['parts' => $this->page($slot, $query), 'options' => $options, 'filters' => $filters, 'otherCpu' => $otherCpu, 'allOtherCpu' => $allOtherCpu];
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
        $boards = DB::table('cpu_motherboard')->whereIn('motherboard_id', Motherboard::pickable()->select('motherboards.id'))
            ->when($build->board && ! $onlyLikely, fn ($query) => $query->where('motherboard_id', $build->board->id))
            ->groupBy('cpu_id')->select('cpu_id')->selectRaw('count(*) as boards_count');

        return ($onlyLikely ? self::likelyCpus($build->board) : Cpu::query())->joinSub($boards, 'b', 'b.cpu_id', '=', 'cpus.id');
    }

    private function boards(Build $build): Builder
    {
        return Motherboard::pickable()->with('manufacturer')->when($build->cpu, fn (Builder $query) => $query
            ->join('cpu_motherboard as l', fn ($join) => $join->on('l.motherboard_id', '=', 'motherboards.id')->where('l.cpu_id', $build->cpu->id)));
    }

    /** The board's memory list; without one, any memory of the board's type that has slots enough. */
    private function memories(Build $build): Builder
    {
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
        if ($build->hasStorageList()) {
            return StorageDevice::query()->join('motherboard_storage_device as l',
                fn ($join) => $join->on('l.storage_device_id', '=', 'storage_devices.id')->where('l.motherboard_id', $build->board->id));
        }

        return StorageDevice::query()->where('storage_devices.type', 'not like', 'M.2%')->where(fn (Builder $query) => $query
            ->where('storage_devices.type', 'like', '%SATA%')->orWhere('storage_devices.interface', 'like', '%SATA%'));
    }

    private function options(Builder $query, string $name, string $column): Collection
    {
        $query = $query->clone()->setEagerLoads([])->whereNotNull($column)->distinct();
        if ($name === 'maker') {
            return $query->join('manufacturers as m', 'm.id', '=', $column)->orderBy('m.name')->pluck('m.name', 'm.id');
        }
        $values = $query->toBase()->orderBy($column)->pluck($column);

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

    private function page(string $slot, Builder $query): LengthAwarePaginator
    {
        $linked = collect($query->getQuery()->joins)->isNotEmpty();
        match ($slot) {
            'cpu' => $query->select('cpus.*', 'b.boards_count')->orderByDesc('b.boards_count')->orderBy('cpus.name'),
            'board' => $query->select('motherboards.*')->when($linked, fn ($query) => $query->addSelect('l.bios', 'l.note'))
                ->orderByDesc('motherboards.chipset')->orderBy('motherboards.title'),
            'memory' => $query->select('memories.*')->when($linked, fn ($query) => $query->addSelect('l.run_speed', 'l.note'))
                ->orderByRaw('cast(memories.speed as unsigned) desc')->orderBy('memories.vendor')->orderBy('memories.part_number'),
            'storage' => $query->select('storage_devices.*')->orderBy('storage_devices.vendor')->orderBy('storage_devices.model'),
        };

        return $query->orderBy($query->getModel()->getQualifiedKeyName())->paginate(self::PER_PAGE)->withQueryString();
    }
}
