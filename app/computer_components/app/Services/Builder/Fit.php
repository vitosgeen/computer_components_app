<?php

namespace App\Services\Builder;

use App\Models\Cooler;
use App\Models\GraphicsCard;
use App\Models\Motherboard;
use App\Models\PcCase;
use App\Models\PowerSupply;

/**
 * Whether a cooler, a graphics card, a power supply and a case go together and with the processor, by the sizes, power and connectors that their manufacturers state.
 * Each check tells its state, a label for the part in the slot if it does not pass, and the numbers behind it.
 */
class Fit
{
    public const FITS = 'fits';

    /** Something needed for the check is not stated, or an adapter or a bracket is needed. */
    public const UNKNOWN = 'unknown';

    /** Slot => the slots whose parts limit the choice for it. */
    public const LIMITS = ['cooler' => ['cpu', 'board', 'case'], 'gpu' => ['psu', 'case'], 'psu' => ['gpu', 'case'], 'case' => ['board', 'cooler', 'gpu', 'psu']];

    /** Sizes of motherboards from the smallest; those of one rank differ too little or in both sides. */
    private const RANKS = ['Mini-ITX' => 1, 'Mini-DTX' => 2, 'DTX' => 3, 'Micro-ATX' => 3, 'ATX' => 4, 'SSI CEB' => 5, 'E-ATX' => 6, 'SSI EEB' => 7, 'XL-ATX' => 7];

    /** The same sizes as motherboards' pages call them. */
    private const ALIASES = ['Micro ATX' => 'Micro-ATX', 'Thin Mini-ITX' => 'Mini-ITX', 'CEB' => 'SSI CEB', 'EEB' => 'SSI EEB'];

    /** Sockets with the same or nearly the same holes: a cooler for one of them may fit the others, though its page does not say so. */
    private const ALIKE_SOCKETS = [
        ['LGA1150', 'LGA1151', 'LGA1155', 'LGA1156', 'LGA1200'], ['LGA1700', 'LGA1851'], ['LGA2011', 'LGA2011-V3', 'LGA2066'],
        ['AM4', 'AM5'], ['AM2', 'AM2+', 'AM3', 'AM3+', 'FM1', 'FM2', 'FM2+'], ['TR4', 'STRX4', 'STR5', 'SWRX8', 'SP3'],
    ];

    /** @return list<string> the slots whose chosen parts limit the choice for this one */
    public static function limiting(Build $build, string $slot): array
    {
        return array_values(array_filter(self::LIMITS[$slot] ?? [], fn (string $other) => $build->$other !== null
            // the processor tells the socket, the motherboard only without it
            && ! ($slot === 'cooler' && $other === 'board' && $build->cpu?->socket)));
    }

    /** @return list<array{state: string, label: string, text: string, slots: list<string>}> the checks of the part in the slot with the rest of the build */
    public static function checks(Build $build, string $slot): array
    {
        if (! isset(self::LIMITS[$slot]) || $build->$slot === null) {
            return [];
        }
        $pairs = [
            'cooler cpu' => fn () => $build->cpu->socket || ! $build->board ? [self::socket('processor', $build->cpu->socket, $build->cooler)] : [],
            'cooler board' => fn () => $build->cpu?->socket ? [] : [self::socket('motherboard', $build->board->socket, $build->cooler)],
            'cooler case' => fn () => [self::cooler($slot === 'case' ? 'Too small for the cooler' : 'Too large', $build->cooler, $build->case)],
            'gpu case' => fn () => [self::length($slot === 'case' ? 'Too small for the card' : 'Too long', 'graphics card', $build->gpu->length_mm, $build->case->max_gpu_mm, $build->case)],
            'gpu psu' => fn () => [self::power($slot === 'gpu' ? 'Needs more power' : 'Too weak', $build->gpu, $build->psu),
                self::connectors($slot === 'gpu' ? 'Needs more connectors' : 'Too few connectors', $build->gpu, $build->psu)],
            'psu case' => fn () => array_filter([
                self::length($slot === 'case' ? 'Too small for the power supply' : 'Too long', 'power supply', $build->psu->length_mm, $build->case->max_psu_mm, $build->case), self::format($build->psu, $build->case)]),
            'board case' => fn () => [self::board($build->board, $build->case)],
        ];
        $checks = [];
        foreach ($pairs as $pair => $check) {
            [$one, $other] = explode(' ', $pair);
            if (in_array($slot, [$one, $other], true) && $build->$one && $build->$other) {
                array_push($checks, ...array_map(fn (array $result) => $result + ['slots' => [$one, $other]], array_values($check())));
            }
        }

        return $checks;
    }

    /** The worst state of the checks; null if there is nothing to check. */
    public static function status(Build $build, string $slot): ?string
    {
        $states = array_column(self::checks($build, $slot), 'state');

        return collect([Build::MISMATCH, self::UNKNOWN, self::FITS])->first(fn (string $state) => in_array($state, $states, true));
    }

    /** The sizes of motherboards that go into the case, the largest first, as SQL to order by; null if the case states none. */
    public static function largestFirst(string $column, PcCase $case): ?string
    {
        $sizes = collect(self::RANKS)->merge(collect(self::ALIASES)->map(fn (string $size) => self::RANKS[$size]))
            ->filter(fn (int $rank, string $size) => self::boardSize($size, $case) === self::FITS);

        return $sizes->isEmpty() ? null : "case $column ".$sizes->map(fn (int $rank, string $size) => "when '$size' then $rank")->join(' ').' else 0 end desc';
    }

    /** Whether a motherboard of this size goes into the case. */
    public static function boardSize(?string $size, PcCase $case): string
    {
        $size = self::ALIASES[$size] ?? $size;
        $listed = array_filter(explode(', ', (string) $case->motherboards));
        if (in_array($size, $listed, true)) {
            return self::FITS;
        }
        $largest = max([0, ...array_map(fn (string $name) => self::RANKS[$name] ?? 0, $listed)]);

        return $largest && (self::RANKS[$size] ?? 0) > $largest ? Build::MISMATCH : self::UNKNOWN;
    }

    /** Whether the cooler can be mounted on the socket. */
    public static function socketFits(?string $socket, Cooler $cooler): string
    {
        $listed = array_filter(explode(', ', (string) $cooler->sockets));
        $isIntel = fn (string $name) => str_starts_with($name, 'LGA');
        if (! $socket || ! $listed) {
            return self::UNKNOWN;
        }
        if (in_array($socket, $listed, true)) {
            return self::FITS;
        }
        $alike = collect(self::ALIKE_SOCKETS)->first(fn (array $sockets) => in_array($socket, $sockets, true), []);
        // a page that names no socket of Intel, or none of AMD, does not tell about them
        $silent = ! array_filter($listed, fn (string $name) => $isIntel($name) === $isIntel($socket));

        return $silent || array_intersect($alike, $listed) ? self::UNKNOWN : Build::MISMATCH;
    }

    private static function socket(string $what, ?string $socket, Cooler $cooler): array
    {
        $text = match (true) {
            ! $socket => "The socket of the $what is not stated.",
            ! $cooler->sockets => 'The cooler does not state the sockets it is for.',
            default => "The $what has socket $socket, the cooler is for ".str_replace(', ', ' / ', $cooler->sockets).'.',
        };
        $state = self::socketFits($socket, $cooler);

        return self::check($state, 'Another socket', $state === self::FITS ? "The cooler is for socket $socket." : $text);
    }

    private static function cooler(string $label, Cooler $cooler, PcCase $case): array
    {
        return match ($cooler->cooler_type) {
            'liquid' => self::radiator($label, $cooler->radiator_mm, $case),
            'air' => self::length($label, 'cooler', $cooler->height_mm, $case->max_cooler_mm, $case, 'height', 'tall'),
            default => self::check(self::UNKNOWN, $label, 'The size of the cooler is not stated.'),
        };
    }

    /** The case states the largest radiator at each place: "front 360, top 280". Radiators have fans of 120 or of 140 mm, and those are not of one width. */
    private static function radiator(string $label, ?int $size, PcCase $case): array
    {
        if ($size === null) {
            return self::check(self::UNKNOWN, $label, 'The size of the radiator is not stated.');
        }
        if ($case->radiators === null) {
            return $case->isOpen() ? self::check(self::FITS, $label, 'The case is open and does not limit the radiator.')
                : self::check(self::UNKNOWN, $label, "The radiator is $size mm, the case does not state which it takes.");
        }
        preg_match_all('/\d+/', $case->radiators, $found);
        $places = array_map('intval', $found[0]);
        $fan = fn (int $radiator) => $radiator % 140 === 0 ? 140 : 120;
        $text = "The radiator is $size mm, ".($places ? 'the case takes up to '.preg_replace('/(\w+) (\d+)/', '$2 mm at the $1', $case->radiators) : 'the case takes none').'.';

        return match (true) {
            array_filter($places, fn (int $place) => $place >= $size && $fan($place) === $fan($size)) !== [] => self::check(self::FITS, $label, $text),
            $size > max([0, ...$places]) => self::check(Build::MISMATCH, $label, $text),
            default => self::check(self::UNKNOWN, $label, "$text Its fans are of another size: see the page of the case."),
        };
    }

    private static function board(Motherboard $board, PcCase $case): array
    {
        $takes = $case->motherboards ? "the case takes $case->motherboards" : 'the case does not state the sizes it takes';

        return self::check(self::boardSize($board->form_factor, $case), 'Too small for the board',
            $board->form_factor ? "The motherboard is $board->form_factor, $takes." : 'The size of the motherboard is not stated.');
    }

    private static function length(string $label, string $what, ?float $length, ?float $limit, PcCase $case, string $measure = 'length', string $long = 'long'): array
    {
        return match (true) {
            $limit === null && $case->isOpen() => self::check(self::FITS, $label, "The case is open and does not limit the $what."),
            ! $length => self::check(self::UNKNOWN, $label, "The $measure of the $what is not stated."),
            $limit === null => self::check(self::UNKNOWN, $label, "The $what is $length mm $long, the case does not state a limit."),
            default => self::check($length <= $limit ? self::FITS : Build::MISMATCH, $label, "The $what is $length mm $long, the case takes up to $limit mm."),
        };
    }

    private static function power(string $label, GraphicsCard $card, PowerSupply $supply): array
    {
        return match (true) {
            ! $card->psu_w => self::check(self::UNKNOWN, $label, 'The graphics card does not state the power supply it needs.'),
            default => self::check($supply->watts >= $card->psu_w ? self::FITS : Build::MISMATCH, $label,
                "The power supply gives $supply->watts W, the maker of the graphics card recommends at least $card->psu_w W."),
        };
    }

    /** The cards state "1 x 16-pin" or "2 x 8-pin + 1 x 6-pin"; an 8-pin cable of a power supply splits and goes into a 6-pin socket too. */
    private static function connectors(string $label, GraphicsCard $card, PowerSupply $supply): array
    {
        $needs = (string) $card->power_connectors;
        if ($needs === 'none') {
            return self::check(self::FITS, $label, 'The graphics card needs no power cable.');
        }
        if (! preg_match('/^\d+ x (16|8|6)-pin( \+ \d+ x (16|8|6)-pin)*$/', $needs)) {
            return self::check(self::UNKNOWN, $label, $needs === '' ? 'The power connectors of the graphics card are not stated.'
                : "The graphics card takes power through $needs: see its page for what that needs.");
        }
        preg_match_all('/(\d+) x (\d+)-pin/', $needs, $parts, PREG_SET_ORDER);
        $count = fn (bool $new) => array_sum(array_map(fn (array $part) => ($part[2] === '16') === $new ? (int) $part[1] : 0, $parts));
        [$new, $old] = [$count(true), $count(false)];
        $text = 'The graphics card needs '.str_replace(' x ', ' × ', $needs).', the power supply has '.(PartPage::cardConnectors($supply) ?? 'none stated').'.';

        return match (true) {
            $supply->pcie_8pin === null || $supply->pcie_16pin === null => self::check(self::UNKNOWN, $label, $text),
            $supply->pcie_16pin >= $new && $supply->pcie_8pin >= $old => self::check(self::FITS, $label, $text),
            // many cards come with an adapter from two or more 8-pin cables
            $supply->pcie_8pin >= $old + 2 * ($new - $supply->pcie_16pin) && $supply->pcie_16pin < $new => self::check(self::UNKNOWN, $label, "$text It would take an adapter: see if one comes with the card."),
            default => self::check(Build::MISMATCH, $label, $text),
        };
    }

    /** Only what is stated is compared: some manufacturers of cases give the length alone. */
    private static function format(PowerSupply $supply, PcCase $case): ?array
    {
        if (! $supply->form_factor || ! $case->psu_form_factor) {
            return null;
        }
        $takes = explode(', ', $case->psu_form_factor);
        $small = str_starts_with($supply->form_factor, 'SFX') && in_array('ATX', $takes, true);
        $text = "The power supply is $supply->form_factor, the case takes $case->psu_form_factor.";

        return match (true) {
            in_array($supply->form_factor, $takes, true) => self::check(self::FITS, '', $text),
            $small => self::check(self::UNKNOWN, '', "$text It would take a bracket: see if one comes with the power supply."),
            default => self::check(Build::MISMATCH, 'Another format', $text),
        };
    }

    private static function check(string $state, string $label, string $text): array
    {
        return compact('state', 'label', 'text');
    }
}
