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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** The parts chosen so far and how they go together: by the lists of the chosen motherboard and, for the optional ones, by Fit. */
class Build
{
    /** The manufacturer lists the part for this board. */
    public const LISTED = 'listed';

    /** The manufacturer lists the memory for this board, but tested it with processors of other series. */
    public const OTHER_CPU = 'other-cpu';

    /** The manufacturer has a list for this board and the part is not on it. */
    public const UNLISTED = 'unlisted';

    /** The manufacturer's site has no such list for this board. */
    public const NO_LIST = 'no-list';

    /** The part does not fit: another socket or memory type, or see Fit. */
    public const MISMATCH = 'mismatch';

    /** Without these a build is not complete. */
    public const REQUIRED = ['cpu', 'board', 'memory', 'storage'];

    /** In the order they are offered after the required ones. */
    public const OPTIONAL = ['cooler', 'gpu', 'psu', 'case'];

    public const SLOTS = [...self::REQUIRED, ...self::OPTIONAL];

    private array $hasList = [];

    private ?array $otherCpuNotes = null;

    private ?array $conflicts = null;

    public function __construct(
        public readonly ?Cpu $cpu = null,
        public readonly ?Motherboard $board = null,
        public readonly ?Memory $memory = null,
        public readonly ?StorageDevice $storage = null,
        public readonly ?Cooler $cooler = null,
        public readonly ?GraphicsCard $gpu = null,
        public readonly ?PowerSupply $psu = null,
        public readonly ?PcCase $case = null,
    ) {}

    /** @param  array<string, int>  $ids  by slot; ids that do not exist leave the slot empty */
    public static function fromIds(array $ids): self
    {
        return new self(
            empty($ids['cpu']) ? null : Cpu::find($ids['cpu']),
            empty($ids['board']) ? null : Motherboard::pickable()->with('manufacturer')->find($ids['board']),
            empty($ids['memory']) ? null : Memory::find($ids['memory']),
            empty($ids['storage']) ? null : StorageDevice::find($ids['storage']),
            empty($ids['cooler']) ? null : Cooler::pickable()->with('manufacturer')->find($ids['cooler']),
            empty($ids['gpu']) ? null : GraphicsCard::pickable()->with('manufacturer')->find($ids['gpu']),
            empty($ids['psu']) ? null : PowerSupply::pickable()->with('manufacturer')->find($ids['psu']),
            empty($ids['case']) ? null : PcCase::pickable()->with('manufacturer')->find($ids['case']),
        );
    }

    /** This build with another part in the slot. */
    public function with(string $slot, Model $part): self
    {
        return new self(...[...array_combine(self::SLOTS, array_map(fn (string $name) => $this->$name, self::SLOTS)), $slot => $part]);
    }

    /** @return array<string, int> */
    public function ids(): array
    {
        return array_filter(array_map(fn ($slot) => $this->$slot?->id, array_combine(self::SLOTS, self::SLOTS)));
    }

    /** Name of the part in the slot; null if the slot is empty. */
    public function title(string $slot): ?string
    {
        return $this->$slot === null ? null : match ($slot) {
            'cpu' => $this->cpu->name,
            'board' => $this->board->manufacturer->name.' '.$this->board->title,
            'memory' => $this->memory->vendor.' '.$this->memory->size,
            'storage' => $this->storage->vendor.' '.$this->storage->model,
            default => PartPage::name($this->$slot),
        };
    }

    /** Manufacturer of the part in the slot; null if the slot is empty. */
    public function maker(string $slot): ?string
    {
        return match ($slot) {
            'cpu' => $this->cpu?->brand,
            'memory', 'storage' => $this->$slot?->vendor,
            default => $this->$slot?->manufacturer->name,
        };
    }

    public function isComplete(): bool
    {
        return array_diff(self::REQUIRED, array_keys($this->ids())) === [];
    }

    /** Only a complete build whose parts go together becomes a post. */
    public function canBeSaved(): bool
    {
        return $this->isComplete() && ! $this->conflicts();
    }

    /** @return list<array{slots: list<string>, text: string}> the parts that do not go together and why, each pair once */
    public function conflicts(): array
    {
        return $this->conflicts ??= collect(self::OPTIONAL)->flatMap(fn (string $slot) => Fit::checks($this, $slot))
            ->where('state', self::MISMATCH)
            ->when($this->status('memory') === self::MISMATCH, fn ($all) => $all->prepend(['slots' => ['memory', 'board'],
                'text' => "The memory is {$this->memory->type}, the motherboard takes ".implode(' or ', $this->memoryTypes()).'.']))
            ->when($this->status('cpu') === self::MISMATCH, fn ($all) => $all->prepend(['slots' => ['cpu', 'board'],
                'text' => "The processor is for socket {$this->cpu->socket}, the motherboard has {$this->board->socket}."]))
            ->unique('text')->values()->all();
    }

    /** Whether no other part with a list is chosen: the build starts with this one. */
    public function startsWith(string $slot): bool
    {
        return array_diff(array_keys($this->ids()), self::OPTIONAL, [$slot]) === [];
    }

    /** Whether some board lists the part; an old link may have memory or a drive that none does. */
    public function isListed(string $slot): bool
    {
        return $slot === 'cpu' || $this->$slot?->boards_count > 0;
    }

    /** The chosen parts but the board in words: "Core i5-12400 and Kingston KF556C36-16"; for a slot, only those that limit it. */
    public function partNames(string $except = ''): string
    {
        $names = array_filter([
            'cpu' => $this->cpu?->name,
            'memory' => $this->memory ? $this->memory->vendor.' '.$this->memory->part_number : null,
            'storage' => $this->title('storage'),
        ]);
        if ($except !== '') {
            $names = array_filter($names, fn (string $slot) => $slot !== $except && $this->isListed($slot), ARRAY_FILTER_USE_KEY);
        }

        return implode(' and ', $names);
    }

    /** The slot to fill next, or null when the build is complete, even without the optional parts. Memory or a drive is followed by a board for it. */
    public function nextSlot(): ?string
    {
        if ($this->board === null && ($this->memory || $this->storage)) {
            return 'board';
        }
        foreach (self::REQUIRED as $slot) {
            if ($this->$slot === null) {
                return $slot;
            }
        }

        return null;
    }

    /**
     * The optional slot to offer after this empty one is filled or skipped.
     * Null if nothing is left to offer, a part is being replaced or a required one is still missing: nextSlot() decides then.
     */
    public function optionalAfter(string $slot): ?string
    {
        if ($this->$slot !== null || array_diff(self::REQUIRED, array_keys($this->ids()), [$slot])) {
            return null;
        }
        $rest = array_slice(self::SLOTS, max(array_search($slot, self::SLOTS, true) + 1, count(self::REQUIRED)));

        return collect($rest)->first(fn (string $next) => $this->$next === null);
    }

    /** @return list<string> memory types the board takes; empty if unknown */
    public function memoryTypes(): array
    {
        return array_values(array_filter(explode('/', (string) $this->board?->memory_type)));
    }

    public function hasCpuList(): bool
    {
        return $this->hasList('cpu_motherboard');
    }

    public function hasMemoryList(): bool
    {
        return $this->hasList('memory_motherboard');
    }

    public function hasStorageList(): bool
    {
        return $this->hasList('motherboard_storage_device');
    }

    /** How the part in the slot goes with the board or, for an optional one, with all it touches; null while there is nothing to compare. */
    public function status(string $slot): ?string
    {
        if (in_array($slot, self::OPTIONAL, true)) {
            return Fit::status($this, $slot);
        }
        if ($this->board === null || $slot === 'board' || $this->$slot === null) {
            return null;
        }

        return match ($slot) {
            'cpu' => $this->statusIn('cpu_motherboard', 'cpu_id', $this->cpu->id)
                ?? match (true) {
                    $this->cpu->socket === $this->board->socket => $this->hasCpuList() ? self::UNLISTED : self::NO_LIST,
                    // FM2 processors go into FM2+ boards, so another socket alone does not tell
                    ! $this->hasCpuList() && PartsCatalog::likelyCpus($this->board)->whereKey($this->cpu->id)->exists() => self::NO_LIST,
                    ! $this->cpu->socket => self::NO_LIST,
                    default => self::MISMATCH,
                },
            'memory' => $this->memory->type && $this->memoryTypes() && ! in_array($this->memory->type, $this->memoryTypes())
                ? self::MISMATCH
                : $this->memoryStatus()
                    ?? ($this->hasMemoryList() ? self::UNLISTED : self::NO_LIST),
            'storage' => $this->statusIn('motherboard_storage_device', 'storage_device_id', $this->storage->id)
                ?? ($this->hasStorageList() ? self::UNLISTED : self::NO_LIST),
        };
    }

    /** @return list<string> notes of the board's memory list that name only processors of other series than the chosen one */
    public function otherCpuNotes(): array
    {
        if ($this->board === null || $this->cpu === null) {
            return [];
        }

        return $this->otherCpuNotes ??= DB::table('memory_motherboard')->where('motherboard_id', $this->board->id)
            ->whereNotNull('note')->distinct()->pluck('note')
            ->filter($this->isForOtherCpu(...))->values()->all();
    }

    /** Whether a note of the board's memory list names only processors of other series than the chosen one. */
    public function isForOtherCpu(?string $note): bool
    {
        return $this->cpu !== null && $this->cpu->socket === $this->board?->socket && CpuSeries::covers($note, $this->cpu) === false;
    }

    private function memoryStatus(): ?string
    {
        $listed = DB::table('memory_motherboard')->where('motherboard_id', $this->board->id)->where('memory_id', $this->memory->id)->first('note');

        return $listed === null ? null : ($this->isForOtherCpu($listed->note) ? self::OTHER_CPU : self::LISTED);
    }

    private function statusIn(string $table, string $column, int $id): ?string
    {
        return DB::table($table)->where('motherboard_id', $this->board->id)->where($column, $id)->exists() ? self::LISTED : null;
    }

    private function hasList(string $table): bool
    {
        return $this->board !== null
            && $this->hasList[$table] ??= DB::table($table)->where('motherboard_id', $this->board->id)->exists();
    }
}
