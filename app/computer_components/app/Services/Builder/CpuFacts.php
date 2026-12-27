<?php

namespace App\Services\Builder;

use App\Models\Cpu;
use App\Models\Motherboard;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** What the makers of motherboards state about one processor: the chipsets whose boards list it, the BIOS and the memory. */
class CpuFacts
{
    /** Fewer boards would say nothing. */
    private const FEWEST = 3;

    /**
     * @param  Collection<int, object>  $boards  that list the processor, with chipset, memory_type and later: whether it needs a later BIOS than the earliest one of the board, null if that is not known
     * @param  Collection<string, int>  $listing  chipset => number of its boards that have a list of processors
     */
    private function __construct(private readonly Cpu $cpu, public readonly Collection $boards, public readonly Collection $listing) {}

    /** Null if few boards list the processor. */
    public static function of(Cpu $cpu): ?self
    {
        $boards = Motherboard::pickable()->join('cpu_motherboard', 'cpu_motherboard.motherboard_id', '=', 'motherboards.id')->where('cpu_id', $cpu->id)
            ->orderBy('motherboards.id')->toBase()->get(['motherboards.id', 'chipset', 'memory_type', 'bios'])->unique('id')->values();
        // for the database "B650" and "b650" are one
        $names = $boards->pluck('chipset')->filter()->unique()->reverse()->mapWithKeys(fn (string $chipset) => [mb_strtolower($chipset) => $chipset]);
        if ($boards->count() < self::FEWEST || $names->isEmpty()) {
            return null;
        }
        $versions = DB::table('cpu_motherboard')->whereIn('motherboard_id', $boards->pluck('id'))->distinct()->get(['motherboard_id', 'bios'])
            ->groupBy('motherboard_id')->map(fn (Collection $rows) => BiosVersion::first($rows->pluck('bios')));
        $listing = Motherboard::pickable()->whereIn('chipset', $boards->pluck('chipset')->filter()->unique())->whereHas('cpus')->toBase()->pluck('chipset')
            ->countBy(fn (string $chipset) => $names[mb_strtolower($chipset)]);
        foreach ($boards as $board) {
            $board->chipset = $names[mb_strtolower((string) $board->chipset)] ?? null;
            $board->later = BiosVersion::isLater(BiosVersion::earliest($board->bios), $versions[$board->id]);
        }

        return new self($cpu, $boards, $listing);
    }

    /** @return Collection<string, object{listed: int, stated: int, later: int}> by chipset, the one with the most boards first */
    public function chipsets(): Collection
    {
        return $this->boards->whereNotNull('chipset')->groupBy('chipset')->map(fn (Collection $boards) => self::count($boards))->sortKeys()->sortByDesc('listed');
    }

    /** @return object{listed: int, stated: int, later: int} for all boards, those without a chipset too */
    public function total(): object
    {
        return self::count($this->boards);
    }

    /** "B650, B850, X870E, B840 and 6 more" */
    public function chipsetNames(): string
    {
        $names = $this->chipsets()->keys();

        return $names->count() > 5 ? $names->take(4)->join(', ').' and '.($names->count() - 4).' more' : $names->join(', ', ' and ');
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

    /** What the page tells, for its title: "motherboards, BIOS and memory". */
    public function topics(): string
    {
        return collect(['motherboards', $this->total()->stated ? 'BIOS' : null, $this->memoryTypes()->isEmpty() ? null : 'memory'])->filter()->join(', ', ' and ');
    }

    /** For the description in search results. */
    public function summary(): string
    {
        $total = $this->total();

        return PartPage::name($this->cpu)." is supported by the {$this->chipsetNames()} ".Str::plural('chipset', $this->chipsets()->count())
            .($this->memoryTypes()->isEmpty() ? '' : ', with '.$this->memoryNames()->join(', ', ' or ').' memory').'. '
            .($total->later ? "See which of $total->listed boards need a BIOS update." : "See $total->listed boards from the makers' lists.");
    }

    private static function count(Collection $boards): object
    {
        return (object) ['listed' => $boards->count(), 'stated' => $boards->whereNotNull('later')->count(), 'later' => $boards->where('later', true)->count()];
    }
}
