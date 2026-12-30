<?php

namespace App\Services\Prices;

use App\Models\Cooler;
use App\Models\Cpu;
use App\Models\GraphicsCard;
use App\Models\Memory;
use App\Models\Motherboard;
use App\Models\PcCase;
use App\Models\PowerSupply;
use App\Models\StorageDevice;
use Illuminate\Database\Eloquent\Model;

/**
 * Finds which of our parts a shop's product is. A wrong price is worse than none, so a product is matched only by the
 * whole model number, or by the whole name of a part followed by nothing that could name another variant.
 */
class PartMatcher
{
    public const KINDS = ['cpu' => Cpu::class, 'board' => Motherboard::class, 'memory' => Memory::class, 'storage' => StorageDevice::class,
        'gpu' => GraphicsCard::class, 'psu' => PowerSupply::class, 'case' => PcCase::class, 'cooler' => Cooler::class];

    // told apart by the code alone; their names in shops are too general
    private const BY_CODE_ONLY = ['memory', 'storage'];

    // words that some sources write and others leave out
    private const NOISE = ['nvidia', 'geforce', 'amd', 'radeon', 'intel', 'asus', 'msi', 'gigabyte'];

    // what may follow the name of a part in the name of a product: a description, not a variant
    private const DESCRIPTION = ['socket', 'lga', 'lga1700', 'lga1851', 'lga1200', 'am4', 'am5', 'atx', 'eatx', 'matx', 'motherboard',
        'graphics', 'video', 'pci', 'pcie', 'power', 'computer', 'case', 'mid', 'full', 'tower', 'cpu', 'liquid', 'air', 'cooler', 'black'];

    private const CPU_DESCRIPTION = ['desktop', 'processor', 'unlocked', 'core', 'cpu', 'box', 'boxed', 'socket', 'am4', 'am5'];

    // what makes it another product wherever it stands after the name
    private const OTHER_PRODUCT = ['oc', 'ti', 'super', 'xt', 'xtx', 'white', 'ice', 'v2', 'v3', 'bundle', 'combo', 'kit'];

    private const SHORTEST_CODE = 5;

    // all that a seller's title may say besides the name: any other word may mean a variant, a spare part or a bundle
    private const TITLE_WORDS = [
        '' => ['new', 'brand', 'sealed', 'genuine', 'factory', 'original', 'oem', 'retail', 'boxed', 'in', 'with', 'warranty', 'free', 'fast',
            'ship', 'shipping', 'us', 'usa', 'gaming', 'pc', 'computer', 'desktop', 'black', 'mm', 'gen',
            'and', 'series', 'edition', 'inch',
            'delivery', 'fedex', 'dhl', 'or'],
        'cpu' => ['processor', 'cpu', 'unlocked', 'core', 'cores', 'thread', 'threads', 'socket', 'lga', 'am4', 'am5', 'ghz', 'generation',
            'up', 'to', 'max', 'turbo', 'boost', 'cache', 'l3', 'mb', 'tdp',
            'graphics', 'quad', 'dual', 'hexa', 'octa', 'six', 'eight', 'nib', 'tray', 'zen', 'ryzen'],
        'board' => ['motherboard', 'mainboard', 'socket', 'lga', 'am4', 'am5', 'atx', 'micro', 'matx', 'eatx', 'itx', 'chipset', 'pcie', 'm2', 'nvme',
            'usb', 'usb4', 'sata', 'hdmi', 'ryzen'],
        'gpu' => ['graphics', 'graphic', 'card', 'video', 'gpu', 'pci', 'pcie', 'express', 'hdmi', 'dp', 'displayport', 'dlss', 'ray', 'tracing',
            'bit'],
        'psu' => ['power', 'supply', 'psu', 'atx', 'fully', 'full', 'modular', '80plus', 'plus', 'gold', 'bronze', 'platinum', 'titanium', 'certified',
            'watt', 'watts', 'pcie', 'ready', 'compact', 'unit', 'gp'],
        'case' => ['case', 'chassis', 'mid', 'full', 'tower', 'tempered', 'glass', 'atx', 'eatx', 'side', 'panel', 'panels',
            'midi', 'matx', 'itx', 'fan', 'fans', 'premium', 'transparent', 'cabinet'],
        'cooler' => ['cpu', 'cooler', 'liquid', 'aio', 'all', 'one', 'air', 'water', 'cooling', 'radiator', 'socket', 'lga', 'am4', 'am5', 'argb', 'fan', 'fans',
            'dual', 'triple', 'tr4'],
    ];

    // numbers that describe: 5.0, 14th, 850W, 12GB, 360mm, 4.7GHz, DDR5, LGA1700
    private const TITLE_NUMBERS = '/^(\d{1,2}|\d+(st|nd|rd|th|w|gb?|mb|mm|nm|ghz|mhz|core|thread|gen)|g?ddr\d\w?|(fc)?(lga)?(115[0156]|1200|1700|1718|1851))$/';

    // the maker's own numbers of a processor: BX80646I34170, SR1PL, 100-100000927BOX
    private const CPU_NUMBERS = '/^(bx\d+\w*|sr\w{3}|100|10\d{7}\w*)$/';

    // phrases that only describe, though their words alone could mean a spare part or several pieces
    private const TITLE_PHRASES = [
        'cpu' => '/\b(no|without|with) cooler\b/i',
        'board' => '/(?<![\w\/-])(\d ?x )?M\.2\b/i',
        'psu' => '/\bsmart fan\b|\bATX \d(\.\d)? compatible\b/i',
        // fans that are in it, the numbers of MSI: 4711377231572, 306-7G18R21-809
        'case' => '/\b\d ?x ?(120|140) ?mm\b|\bargb (?=fans?\b)|\bPZ\K project zero\b|\b(mini|micro)[- ](?=tower|atx|itx)|\bpre-?installed\b|\b(270-degree|triple-sided) (?=tempered)|\b471\d{10}\b|\b306-7G\w+(-\w+)?|~\w~/i',
        'cooler' => '/\bfor (?=(intel|amd|lga|am\d|socket)\b)/i',
    ];

    // spare parts are called by these words too, so the title must also have one of the second list
    private const NEEDS = [
        'case' => [['panel', 'panels', 'glass', 'fan', 'fans'], ['case', 'chassis', 'tower']],
        'cooler' => [['fan', 'fans', 'radiator'], ['cooler', 'cooling', 'aio', 'liquid']],
    ];

    // eBay cuts titles at this length, often in the middle of a word
    private const CUT_TITLE = 75;

    /** @var array<int, array{memory: ?string, gb: ?float, modules: int, chipset: string, alike: ?string, maker: string, makerWords: list<string>, codes: list<list<string>>}> by id of the part */
    private array $parts = [];

    public function __construct(private string $kind)
    {
        $query = (self::KINDS[$kind])::query();
        if (method_exists(self::KINDS[$kind], 'scopePickable')) {
            $query->pickable();
        }
        if (method_exists(self::KINDS[$kind], 'manufacturer')) {
            $query->with('manufacturer');
        }
        foreach ($query->lazyById() as $part) {
            $codes = match ($kind) {
                'cpu' => [$part->name],
                // the lists of board makers add the version of the chips or the profile: "CMK16GX4M2B3200C16(Ver4.24)"
                'memory' => [preg_replace('/[\s(（]+(ver\b|ver\d|profile\s*\d).*$/iu', '', $part->part_number)],
                'storage' => $this->storageCodes($part->model),
                'board' => [$part->title],
                default => [$part->name, $part->model],
            };
            $maker = $part->manufacturer->name ?? $part->brand ?? $part->vendor ?? '';
            $this->parts[$part->id] = [
                'memory' => strtolower((string) $part->memory_type) ?: null,
                'gb' => $kind === 'gpu' ? $part->memory_gb : null,
                'modules' => $kind === 'memory' ? (int) $part->modules : 1,
                'chipset' => $kind === 'board' ? strtolower((string) $part->chipset) : '',
                'alike' => $this->alike($part),
                'maker' => $this->maker($maker),
                'makerWord' => $this->firstWord($maker), // as the maker writes it, for searches
                'makerWords' => preg_split('/[^a-z0-9]+/', strtolower($maker)),
                'codes' => array_values(array_filter(array_map($this->words(...), array_filter(preg_replace('/\s*\(rev\..*?\)/i', '', $codes))),
                    fn (array $words) => strlen(implode('', $words)) >= self::SHORTEST_CODE)),
            ];
        }
        if ($kind === 'board') {
            $this->addShortNames();
        }
    }

    /**
     * What parts that may replace each other share, in words to search for; null when it is not known.
     * The memory of boards and cards is compared besides, see alikeTo().
     */
    private function alike(Model $part): ?string
    {
        return match ($this->kind) {
            'board' => $part->chipset && $part->memory_type ? $part->chipset : null,
            'gpu' => $part->gpu && $part->memory_gb ? implode(' ', $this->words($part->gpu)) : null,
            'psu' => $part->watts ? "{$part->watts}W power supply" : null,
            'cooler' => $part->radiator_mm ? "$part->radiator_mm liquid cooler" : null,
            default => null,
        };
    }

    /** Sellers leave out the series: "Z790M-PLUS D5 V20" of "BATTLE-AX Z790M-PLUS D5 V20", if the maker has no other such board. */
    private function addShortNames(): void
    {
        $names = [];
        foreach ($this->parts as $id => $part) {
            $code = $part['codes'][0] ?? [];
            $model = array_key_first(array_filter($code, fn (string $word) => $part['chipset'] !== '' && str_starts_with($word, $part['chipset'])));
            if ($code !== []) {
                $short = array_slice($code, $model ?? 0);
                $names[$part['maker'].' '.implode(' ', $short)][implode(' ', $code)][$id] = $short;
            }
        }
        foreach ($names as $boards) {
            foreach (count($boards) === 1 ? current($boards) : [] as $id => $short) {
                $telling = array_filter(array_slice($short, 1), fn (string $word) => ! in_array($word, [...self::TITLE_WORDS[''], ...self::TITLE_WORDS['board']], true)
                    && ! preg_match(self::TITLE_NUMBERS, $word)); // "B650M GAMING" may be any board
                if ($telling && $short !== $this->parts[$id]['codes'][0]) {
                    $this->parts[$id]['codes'][] = $short;
                }
            }
        }
    }

    public function count(): int
    {
        return count($this->parts);
    }

    /**
     * @param  array{name: string, maker: string, model: string}  $product
     * @return list<int> ids; several when our rows differ only in what the shop does not tell, such as a revision
     */
    public function find(array $product): array
    {
        $maker = $this->maker($product['maker']);
        $parts = array_filter($this->parts, fn (array $part) => $part['maker'] === $maker);

        $model = implode('', $this->words($product['model']));
        $found = array_keys(array_filter($parts, fn (array $part) => in_array($model, array_map('implode', $part['codes']), true)));
        if ($found !== [] || in_array($this->kind, self::BY_CODE_ONLY, true)) {
            return $found;
        }

        $name = $this->words($product['name']);
        $longest = 0;
        foreach ($parts as $id => $part) {
            foreach ($part['codes'] as $code) {
                $length = count($code);
                if ($length >= $longest && $length > 1 && $this->isNamed($code, $name, $part)) {
                    $found = $length > $longest ? [$id] : [...$found, $id];
                    $longest = $length;
                }
            }
        }

        return array_values(array_unique($found));
    }

    /** What to search a shop for to find the part, or null when the part has no name to go by. */
    public function searchWords(int $id): ?string
    {
        $part = $this->parts[$id] ?? null;
        $code = $part['codes'][0] ?? null;

        if ($code !== null && $this->kind === 'gpu') {
            $code = $this->withoutMemory($code);
        }

        return $code === null ? null : implode(' ', in_array($code[0], [$part['maker'], $part['makerWord']], true) ? $code : array_filter([$part['makerWord'], ...$code]));
    }

    /** The same in fewer words, without the maker: finds listings that leave something out, and also those of other parts. */
    public function shortWords(int $id): ?string
    {
        $codes = $this->parts[$id]['codes'] ?? [];

        return $codes === [] ? null : implode(' ', $this->kind === 'gpu' ? $this->withoutMemory($codes[0]) : ($this->kind === 'board' ? end($codes) : $codes[0]));
    }

    /** What to search for to find parts of the same maker that may replace this one, or null for kinds without such. */
    public function alikeWords(int $id): ?string
    {
        $part = $this->parts[$id] ?? null;

        return isset($part['alike']) && $part['maker'] !== '' ? "$part[maker] $part[alike]" : null;
    }

    /** @return list<int> all parts that have the same alikeWords() */
    public function groupOf(int $id): array
    {
        $words = $this->alikeWords($id);

        return $words === null ? [] : array_values(array_filter(array_keys($this->parts), fn (int $other) => $this->alikeWords($other) === $words));
    }

    /** @return list<int> the parts that alikeWords() is about, without this one and its revisions */
    public function alikeTo(int $id): array
    {
        $same = fn (array $part) => [$part['maker'], $part['alike'], $part['memory'], $part['gb']];
        $one = $this->parts[$id] ?? null;
        if (! isset($one['alike'], $one['codes'][0])) {
            return [];
        }

        return array_keys(array_filter($this->parts, fn (array $part) => $same($part) === $same($one) && ($part['codes'][0] ?? null) !== $one['codes'][0]));
    }

    /**
     * The same as find() for a title that a seller made up: the maker is
     * somewhere in it, and the name is among words that only describe the part.
     *
     * @return list<int>
     */
    public function findInTitle(string $title): array
    {
        $name = $this->words(preg_replace(self::TITLE_PHRASES[$this->kind] ?? '/^$/', ' ', $title));
        [$spare, $whole] = self::NEEDS[$this->kind] ?? [[], []];
        if (array_intersect($spare, $name) && ! array_intersect($whole, $name)) {
            return [];
        }
        if ($this->kind === 'case' && preg_match('/\b(case|chassis|tower) (cooling )?fans?\b/i', $title)) {
            return [];
        }
        $squeezed = preg_replace('/[^a-z0-9]+/', '', strtolower($title)); // "G.Skill" is "gskill" here and in the maker
        $cut = mb_strlen($title) >= self::CUT_TITLE || preg_match('/(\.\.\.|…)$/u', $title);
        $cutWord = $cut && ! in_array(end($name), ['box', 'pro'], true) ? end($name) : null;
        $tellsSize = (bool) preg_grep('/^\d+gb?$/', $name);
        $found = [];
        $longest = 0;
        foreach ($this->parts as $id => $part) {
            // AMD and Intel are often left out: the name of a processor is enough
            if ($this->kind !== 'cpu' && ! str_contains($squeezed, $part['maker'])) {
                continue;
            }
            foreach ($part['codes'] as $code) {
                if ($this->kind === 'gpu') {
                    if (preg_grep('/^\d+gb?$/', $code) && ! $tellsSize) {
                        continue; // the size is in our name because there are others
                    }
                    $code = $this->withoutMemory($code);
                }
                $length = count($code);
                $others = $length >= $longest ? $this->others($code, $name) : null;
                if ($others !== null && (in_array($this->kind, self::BY_CODE_ONLY, true) ? $this->endsThere($code, $title, $part) : $this->onlyDescribe($others, $code, $part, $cutWord))) {
                    $found = $length > $longest ? [$id] : [...$found, $id];
                    $longest = $length;
                }
            }
        }
        $found = array_values(array_unique($found));
        $sizes = array_unique(array_map(fn (int $id) => $this->parts[$id]['gb'], $found), SORT_REGULAR);

        return count($sizes) > 1 ? [] : $found; // the card is sold with 8 and with 16 GB, and the title does not tell which
    }

    /** A code that goes on is of another variant: "F5-6000J3038F16GX2-TZ5N-W" is the white one. One stick is not the kit. */
    private function endsThere(array $code, string $title, array $part): bool
    {
        return preg_match('/'.implode('[^a-z0-9]*', $code).'(?![-\/]?[a-z0-9])/i', $title)
            && ! ($part['modules'] > 1 && preg_match('/\b1\s*x\s*\d/i', $title));
    }

    /**
     * @param  list<string>  $words  of a title without the name
     * @param  list<string>  $code  the name
     */
    private function onlyDescribe(array $words, array $code, array $part, ?string $cutWord): bool
    {
        // the words left out of a short name of a board may be a variant's: "Z790M-PLUS AX" is not "BATTLE-AX Z790M-PLUS"
        $names = $this->kind === 'board' ? $code : array_merge(...$part['codes']);
        $known = [...self::TITLE_WORDS[''], ...self::TITLE_WORDS[$this->kind], ...$part['makerWords'], $part['chipset'], ...$names];
        foreach ($words as $word) {
            $isKnown = in_array($word, $known, true) || preg_match(self::TITLE_NUMBERS, $word)
                || ($this->kind === 'cpu' && preg_match(self::CPU_NUMBERS, $word))
                || ($word === $cutWord && strlen($word) > 3 && array_filter($known, fn (string $whole) => str_starts_with($whole, $word)));
            if (! $isKnown || $this->contradicts($word, $part)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The name of a card without what sellers write in their own way or leave out; contradicts() compares the memory.
     *
     * @param  list<string>  $code
     * @return list<string>
     */
    private function withoutMemory(array $code): array
    {
        return array_values(array_filter($code, fn (string $word) => $word !== 'edition' && ! preg_match('/^(\d+gb?|g?ddr\d\w?)$/', $word))) ?: $code;
    }

    /** Whether the word tells another memory than the part has. */
    private function contradicts(string $word, array $part): bool
    {
        return (preg_match('/^g?ddr\d/', $word) && $part['memory'] && $word !== $part['memory'])
            || ($this->kind === 'gpu' && $part['gb'] && preg_match('/^(\d+)gb?$/', $word, $size) && (float) $size[1] !== $part['gb']);
    }

    /**
     * The words of a title besides the name, or null when the name is not there. Sellers write the words of a card's
     * name in any order: "RTX 4060 Ti 8GB OC Dual".
     *
     * @param  list<string>  $code
     * @param  list<string>  $name
     * @return ?list<string>
     */
    private function others(array $code, array $name): ?array
    {
        if ($this->kind === 'gpu') {
            return array_diff($code, $name) === [] ? array_values(array_diff($name, $code)) : null;
        }
        foreach (array_keys($name, $code[0], true) as $at) {
            if (array_slice($name, $at, count($code)) === $code) {
                return [...array_slice($name, 0, $at), ...array_slice($name, $at + count($code))];
            }
        }

        return null;
    }

    /**
     * Whether the product's name is this name of the part and then only a description that agrees with the part.
     *
     * @param  list<string>  $code
     * @param  list<string>  $name
     * @param  array{memory: ?string, gb: ?float}  $part
     */
    private function isNamed(array $code, array $name, array $part): bool
    {
        if (array_slice($name, 0, count($code)) !== $code) {
            return false;
        }
        $rest = array_slice($name, count($code));
        foreach ($rest as $word) {
            if (in_array($word, self::OTHER_PRODUCT, true) || $this->contradicts($word, $part)) {
                return false;
            }
        }
        $next = $rest[0] ?? null;

        return $next === null || ($this->kind === 'cpu'
            ? in_array($next, self::CPU_DESCRIPTION, true) || preg_match('/^\d+(th|nd|rd)?$/', $next)
            : in_array($next, self::DESCRIPTION, true) || preg_match('/^(g?ddr\d|\d+gb?$)/', $next));
    }

    /**
     * Codes in the name of a drive: CT2000T705SSD3 of "T705 CT2000T705SSD3", ZP1000GM3A012 of "FireCuda 520 LE-ZP1000GM3A012".
     * Names such as SN850X do not tell the size, so they are not codes.
     *
     * @return list<string>
     */
    private function storageCodes(string $model): array
    {
        $isCode = fn (string $text) => strlen($text) >= 8 && preg_match_all('/\d/', $text) >= 3 && preg_match_all('/[a-z]/i', $text) >= 3;
        $codes = array_filter(preg_split('/[^a-z0-9]+/i', $model), $isCode);

        return array_values($codes ?: array_filter(preg_split('/[\s()]+/', $model), $isCode));
    }

    /** @return list<string> */
    private function words(string $text): array
    {
        $text = preg_replace('/\b(\d+)\s+gb\b/i', '$1gb', $text);
        $text = str_replace('+', ' plus ', mb_strtolower(preg_replace('/[™®\x{AD}]|\((r|tm)\)/iu', '', $text)));

        return array_values(array_diff(preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY), self::NOISE));
    }

    private function maker(string $name): string
    {
        $maker = $this->firstWord($name);

        return $this->kind === 'memory' ? MemorySpecs::maker($maker) : $maker;
    }

    private function firstWord(string $name): string
    {
        return strtok(preg_replace('/[^a-z0-9 ]/', '', strtolower($name)), ' ') ?: '';
    }
}
