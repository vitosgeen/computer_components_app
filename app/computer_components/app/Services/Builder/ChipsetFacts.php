<?php

namespace App\Services\Builder;

use App\Models\Cpu;
use App\Models\Motherboard;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** What the makers of motherboards state about all boards on one chipset: the processors, the BIOS they need and the memory. */
class ChipsetFacts
{
    /**
     * @param  Collection<int, object>  $boards  with memory_type, memory_slots and max_memory_gb
     * @param  int  $listing  boards that have a list of processors
     * @param  Collection<string, object{listed: int, stated: int, all: int, some: int}>  $generations  the newest first: how many boards list processors
     *                                                                                                  of the generation, state the BIOS for them, and need a later one than their earliest for all or for some of them
     */
    private function __construct(
        public readonly string $chipset,
        public readonly string $socket,
        public readonly Collection $boards,
        public readonly int $listing,
        public readonly Collection $generations,
    ) {}

    /** Null if no board lists processors of generations that we know. */
    public static function of(string $chipset): ?self
    {
        $boards = Motherboard::pickable()->where('chipset', $chipset)->toBase()->get(['id', 'socket', 'memory_type', 'memory_slots', 'max_memory_gb']);
        $socket = $boards->countBy('socket')->sortDesc()->keys()->first();
        if ($socket === null || CpuGenerations::of($socket) === []) {
            return null;
        }
        $boards = $boards->where('socket', $socket)->values();
        $cpus = Cpu::where('socket', $socket)->pluck('name', 'id')->map(fn (string $name) => CpuGenerations::find($socket, $name));
        $links = DB::table('cpu_motherboard')->whereIn('motherboard_id', $boards->pluck('id'))->get(['motherboard_id', 'cpu_id', 'bios'])->groupBy('motherboard_id');
        $known = [];
        $counts = array_fill_keys(array_reverse(CpuGenerations::of($socket)), ['listed' => 0, 'stated' => 0, 'all' => 0, 'some' => 0]);
        foreach ($links as $rows) {
            $versions = $rows->map(function (object $row) use (&$known) {
                return $known[$row->bios ?? ''] ??= [BiosVersion::earliest($row->bios)];
            })->map(fn (array $version) => $version[0]);
            $stated = $versions->filter(fn (?string $version) => $version !== null)->unique()->all();
            usort($stated, BiosVersion::compare(...));
            $later = []; // generation => whether each processor needs a later version than the earliest of the board
            foreach ($rows as $i => $row) {
                if ($generation = $cpus[$row->cpu_id] ?? null) {
                    $later[$generation] ??= [];
                    if ($versions[$i] !== null) {
                        $later[$generation][] = $versions[$i] === BiosVersion::BETA || $versions[$i] !== $stated[0];
                    }
                }
            }
            foreach ($later as $generation => $needs) {
                $counts[$generation]['listed']++;
                $counts[$generation]['stated'] += $needs === [] ? 0 : 1;
                $counts[$generation]['all'] += $needs !== [] && ! in_array(false, $needs, true) ? 1 : 0;
                $counts[$generation]['some'] += in_array(true, $needs, true) && in_array(false, $needs, true) ? 1 : 0;
            }
        }
        $generations = collect($counts)->filter(fn (array $count) => $count['listed'] > 0)->map(fn (array $count) => (object) $count);

        return $generations->isEmpty() ? null : new self($chipset, $socket, $boards, $links->count(), $generations);
    }

    /** @return list<string> generations that at least half of the boards list, the oldest first; a few boards list others too */
    public function supported(): array
    {
        $usual = $this->generations->filter(fn (object $count) => $count->listed * 2 >= $this->listing);

        // the keys "7000" became numbers
        return ($usual->isEmpty() ? $this->generations : $usual)->keys()->reverse()->map(strval(...))->values()->all();
    }

    public function processors(): string
    {
        return CpuGenerations::name($this->socket, ...$this->supported());
    }

    /** The newest generation of the usual ones, whose BIOS is stated: most questions are about it. */
    public function newest(): ?string
    {
        return collect($this->supported())->reverse()->first(fn (string $generation) => $this->generations[$generation]->stated > 0);
    }

    /** @return Collection<string, int> type => number of boards, the most common first */
    public function memoryTypes(): Collection
    {
        return $this->boards->whereNotNull('memory_type')->countBy('memory_type')->sortDesc();
    }

    /** @return Collection<int, string> "DDR4", "DDR3"; a board with slots for both is "DDR3/DDR4" */
    public function memoryNames(): Collection
    {
        return $this->memoryTypes()->keys()->flatMap(fn (string $type) => explode('/', $type))->unique()->values();
    }

    /** @return Collection<int, int> slots => number of boards */
    public function memorySlots(): Collection
    {
        return $this->boards->where('memory_slots', '>', 0)->countBy('memory_slots')->sortKeysDesc();
    }

    /** @return Collection<int, int> the most memory that a board takes, in GB => number of boards */
    public function memoryLimits(): Collection
    {
        return $this->boards->where('max_memory_gb', '>', 0)->countBy('max_memory_gb')->sortKeysDesc();
    }

    /** What the page tells, for its title: "processors, BIOS and memory". */
    public function topics(): string
    {
        return collect(['processors', $this->newest() === null ? null : 'BIOS', $this->memoryTypes()->isEmpty() ? null : 'memory'])->filter()->join(', ', ' and ');
    }

    /** For the description in search results. */
    public function summary(): string
    {
        $newest = $this->newest();

        return "$this->chipset motherboards support {$this->processors()} processors (socket $this->socket)"
            .($this->memoryTypes()->isEmpty() ? '' : ' and '.$this->memoryNames()->join(', ', ' or ').' memory').'.'
            .($newest === null ? '' : ' See when '.CpuGenerations::name($this->socket, $newest).' needs a BIOS update.');
    }
}
