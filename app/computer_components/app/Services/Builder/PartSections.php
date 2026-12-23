<?php

namespace App\Services\Builder;

use App\Models\Manufacturer;
use App\Models\Motherboard;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** The parts of the lists that have a page of their own, such as /motherboards/am5: one value of one filter. */
class PartSections
{
    /** Filters of PartsCatalog whose values have pages. */
    private const FILTERS = ['board' => ['socket', 'chipset', 'maker'], 'cpu' => ['socket'], 'memory' => ['type'], 'storage' => [],
        'cooler' => ['type', 'radiator', 'socket', 'maker'], 'gpu' => ['chip', 'maker', 'brand'], 'psu' => ['watts', 'efficiency', 'maker'], 'case' => ['fits', 'maker', 'type']];

    /** An address that starts with a number is that of a part, so the 970 chipset has no page; "750w" and "360mm" are not numbers. */
    public const SLUG = '(?:[A-Za-z][A-Za-z0-9-]*|[0-9]+(?:[Ww]|[Mm]{2}))';

    /** A page with fewer parts would say nothing. */
    private const FEWEST = 3;

    /** @var array<string, Collection> */
    private array $sections = [];

    public function __construct(private readonly PartsCatalog $catalog) {}

    /** @return Collection<string, object{slug: string, filter: string, value: string, name: string, count: int}> by slug, the largest of a filter first */
    public function of(string $slot): Collection
    {
        return collect(self::FILTERS[$slot])->flatMap(fn (string $filter) => $this->by($slot, $filter))->unique('slug')->keyBy('slug');
    }

    /** The section that shows the same as the filters, if there is one. */
    public function matching(string $slot, array $filters): ?object
    {
        $filter = array_key_first($filters);
        if (count($filters) !== 1 || ! in_array($filter, self::FILTERS[$slot], true)) {
            return null;
        }

        // only one of two sections with the same address has a page
        return $this->of($slot)->first(fn (object $section) => $section->filter === $filter && self::same($section, $filters));
    }

    /** Whether the filters have the value of the section; for the database "Team" and "TEAM" are one. */
    public static function same(object $section, array $filters): bool
    {
        return mb_strtolower((string) ($filters[$section->filter] ?? '')) === mb_strtolower($section->value);
    }

    private function by(string $slot, string $filter): Collection
    {
        return $this->sections["$slot $filter"] ??= value(function () use ($slot, $filter) {
            $column = PartsCatalog::FILTERS[$slot][$filter];
            if ($filter === 'fits' || ($slot === 'cooler' && $filter === 'socket')) {
                return $this->byListed($slot, $filter, $column);
            }
            $counts = $this->catalog->query($slot, new Build)->setEagerLoads([])->toBase()->whereNotNull($column)
                ->groupBy($column)->select("$column as value")->selectRaw('count(*) as parts')->having('parts', '>=', self::FEWEST)
                ->orderByDesc('parts')->orderBy('value')->pluck('parts', 'value');
            $names = $filter === 'maker' ? Manufacturer::pluck('name', 'id') : null;

            return $counts->map(fn ($count, $value) => (object) [
                'slug' => self::slug(($names[$value] ?? $value).(['watts' => 'w', 'radiator' => 'mm'][$filter] ?? '')),
                'filter' => $filter, 'value' => (string) $value, 'count' => (int) $count,
                'name' => match ($filter) {
                    'watts' => $value.'W',
                    'efficiency' => "80 PLUS $value",
                    'radiator' => "$value mm",
                    'type' => ucfirst($value),
                    default => (string) ($names[$value] ?? $value),
                },
            ])->filter(fn (object $section) => preg_match('/^'.self::SLUG.'$/', $section->slug))->values();
        });
    }

    /** A case is in the section of every size of motherboards that it takes, a cooler in that of every socket. */
    private function byListed(string $slot, string $filter, string $column): Collection
    {
        return $this->catalog->forSlot($slot, new Build, [], page: 1)['options'][$filter]->map(function (string $value) use ($slot, $filter, $column) {
            $parts = $this->catalog->query($slot, new Build);
            PartsCatalog::narrow($parts, $column, $value);

            return (object) ['slug' => self::slug($value), 'filter' => $filter, 'value' => $value, 'name' => $value, 'count' => $parts->count()];
        })->where('count', '>=', self::FEWEST)
            ->filter(fn (object $section) => preg_match('/^'.self::SLUG.'$/', $section->slug))->values();
    }

    public static function url(string $slot, ?object $section = null, array $query = []): string
    {
        return route('parts', ['kind' => array_search($slot, PartPage::KINDS, true), 'section' => $section?->slug] + $query);
    }

    /** "AM3+" and "AM3" are different sockets. */
    public static function slug(string $name): string
    {
        return Str::slug(str_replace('+', '-plus', $name));
    }

    /** What the section has, in a sentence: for the visitor and for the description in search results. */
    public function about(string $slot, ?object $section, int $total): string
    {
        $number = number_format($total);
        if ($slot !== 'board') {
            return match ($slot) {
                'cpu' => "$number processors ".($section ? "for the $section->name socket, " : 'from AMD and Intel, ')
                    .'with the motherboards whose manufacturer lists each of them.',
                'memory' => "$number ".($section ? "$section->name " : '').'memory modules that motherboard manufacturers tested, with the boards they were tested on.',
                'storage' => "$number SSDs and hard drives that motherboard manufacturers tested, with the boards they were tested on.",
                'cooler' => "$number processor coolers".match ($section?->filter) {
                    null => '',
                    'maker' => " from $section->name",
                    'type' => $section->value === 'liquid' ? ' with a radiator' : ' without liquid',
                    'radiator' => " with a $section->name radiator",
                    'socket' => " for the $section->name socket",
                }.', with their size, fans, noise and the sockets they fit.',
                'gpu' => "$number graphics cards".match ($section?->filter) {
                    null => '',
                    'maker' => " from $section->name",
                    'brand' => " with $section->name chips",
                    'chip' => " with the $section->name chip",
                }.', with their size, power connectors and the power supply that the manufacturer recommends.',
                'psu' => "$number power supplies".match ($section?->filter) {
                    null => '',
                    'maker' => " from $section->name",
                    'watts' => " of $section->name",
                    'efficiency' => " with the $section->name certificate",
                }.', with their efficiency, length and connectors.',
                'case' => "$number cases".match ($section?->filter) {
                    null => '',
                    'maker' => " from $section->name",
                    'fits' => " that take $section->name motherboards",
                    'type' => " of the $section->name size",
                }.', with the longest graphics card, the tallest cooler and the largest radiator that fit.',
            };
        }
        $has = fn (string $column) => Motherboard::pickable()->where(PartsCatalog::FILTERS['board'][$section->filter], $section->value)
            ->whereNotNull($column)->groupBy($column)->orderByRaw('count(*) desc')->orderBy($column)->limit(6)->pluck($column);
        $sockets = $section && $section->filter !== 'socket' ? $has('motherboards.socket') : collect();
        $memory = $section && $section->filter !== 'maker' ? $has('motherboards.memory_type') : collect();
        $facts = match ($section?->filter) {
            null => '',
            'socket' => " with the $section->name socket",
            'chipset' => " on the $section->name chipset",
            'maker' => " from $section->name",
        }.($sockets->isEmpty() ? '' : ($section->filter === 'maker' ? ' with sockets such as ' : ' with the ').$sockets->join(', ', ' and ')
            .($section->filter === 'maker' ? '' : ' '.Str::plural('socket', $sockets->count())))
            .($memory->isEmpty() ? '' : ($sockets->isEmpty() ? ' and ' : ', for ').$memory->join(', ', ' or ').' memory');

        return "$number motherboards$facts. See the processors, memory and drives that the manufacturer lists for each.";
    }
}
