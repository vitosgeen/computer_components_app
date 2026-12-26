<?php

namespace App\Services\Builder;

use App\Models\GraphicsCard;
use App\Models\PcCase;
use Illuminate\Support\Collection;

/** What the makers of graphics cards state about all cards with one chip: the power supply they recommend and the length. */
class ChipFacts
{
    /** @param Collection<int, GraphicsCard> $cards */
    private function __construct(public readonly string $chip, private readonly Collection $cards) {}

    /** Null if no card states both the power supply and the length. */
    public static function of(string $chip): ?self
    {
        return self::from($chip, GraphicsCard::pickable()->with('manufacturer')->where('gpu', $chip)->orderBy('name')->get());
    }

    /** @return Collection<string, Collection<int, array{object, self}>> maker of the chips => the sections of chips with their facts, the newest first */
    public static function chart(PartSections $sections): Collection
    {
        $cards = GraphicsCard::pickable()->orderBy('name')->get(['id', 'gpu', 'brand', 'psu_w', 'length_mm', 'power_connectors'])
            ->groupBy(fn (GraphicsCard $card) => mb_strtolower($card->gpu));

        return $sections->of('gpu')->where('filter', 'chip')
            // RX VEGA came between the RX 500 and the RX 5000
            ->sortByDesc(fn (object $section) => str_ireplace('VEGA ', '6', $section->name), SORT_NATURAL)
            ->map(fn (object $section) => [$section, self::from($section->name, $cards[mb_strtolower($section->value)] ?? collect())])
            ->filter(fn (array $row) => $row[1] !== null)->values()
            ->groupBy(fn (array $row) => $row[1]->cards->countBy('brand')->sortDesc()->keys()->first() ?: 'Other')
            ->sortByDesc(fn (Collection $rows) => $rows->count());
    }

    private static function from(string $chip, Collection $cards): ?self
    {
        $facts = new self($chip, $cards);

        return $facts->watts()->isEmpty() || $facts->byLength()->isEmpty() ? null : $facts;
    }

    public function count(): int
    {
        return $this->cards->count();
    }

    /** @return Collection<int, int> watts of the recommended power supply => number of cards, the least first */
    public function watts(): Collection
    {
        return $this->cards->where('psu_w', '>', 0)->countBy('psu_w')->sortKeys();
    }

    /** @return Collection<string, int> connectors such as "2 × 8-pin" => number of cards, the most common first */
    public function connectors(): Collection
    {
        return $this->cards->whereNotNull('power_connectors')->countBy('power_connectors')->sortDesc()
            ->mapWithKeys(fn (int $cards, string $connectors) => [str_replace(' x ', ' × ', $connectors) => $cards]);
    }

    /** All connectors in a few words, for the chart. */
    public function connectorNames(): string
    {
        $silent = $this->count() - $this->connectors()->sum();
        $names = $this->connectors()->keys()->map(fn (string $name) => $name === 'none' ? 'no cable' : $name)->join(', ', ' or ');

        return ucfirst(implode(', ', array_filter([$names, match (true) {
            $silent === 0 => null,
            $names === '' => 'not stated',
            default => "not stated for $silent",
        }])));
    }

    public function shortest(): GraphicsCard
    {
        return $this->byLength()->first();
    }

    public function longest(): GraphicsCard
    {
        return $this->byLength()->last();
    }

    /** @return array{all: int, longest: int, shortest: int} how many cases state a limit, and how many of them take the longest and the shortest card */
    public function cases(): array
    {
        $limits = PcCase::pickable()->whereNotNull('max_gpu_mm')->pluck('max_gpu_mm');

        return ['all' => $limits->count()] + array_map(fn (GraphicsCard $card) => $limits->filter(fn ($limit) => $limit >= $card->length_mm)->count(),
            ['longest' => $this->longest(), 'shortest' => $this->shortest()]);
    }

    /** For the description in search results. */
    public function summary(): string
    {
        $cards = $this->watts()->sum();

        return "$this->chip: ".($cards === 1 ? 'the maker of 1 card recommends' : "the makers of $cards cards recommend").' a power supply of '.self::range($this->watts()->keys()->first(), $this->watts()->keys()->last(), 'W')
            .'. The cards are '.self::range($this->shortest()->length_mm, $this->longest()->length_mm, 'mm').' long. See which fit your case.';
    }

    public static function range(float $from, float $to, string $unit): string
    {
        return $from === $to ? "$from $unit" : "$from to $to $unit";
    }

    /** @return Collection<int, GraphicsCard> cards that state the length, the shortest first */
    public function byLength(): Collection
    {
        return $this->cards->where('length_mm', '>', 0)->sortBy('length_mm')->values();
    }
}
