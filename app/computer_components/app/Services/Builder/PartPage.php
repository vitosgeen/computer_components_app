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
use Illuminate\Support\Str;

/** What the page of one part needs: its address, name and specifications. */
class PartPage
{
    /** First part of the address => kind of part, as in Build::SLOTS. */
    public const KINDS = ['motherboards' => 'board', 'processors' => 'cpu', 'memory' => 'memory', 'drives' => 'storage',
        'coolers' => 'cooler', 'graphics-cards' => 'gpu', 'power-supplies' => 'psu', 'cases' => 'case'];

    /** "graphics cards", as in a heading or the menu */
    public static function plural(string $kind): string
    {
        return str_replace('-', ' ', $kind);
    }

    public static function name(Model $part): string
    {
        [$maker, $title] = match (true) {
            $part instanceof Cpu => [$part->brand, $part->name],
            $part instanceof Memory => [$part->vendor, $part->part_number],
            $part instanceof StorageDevice => [$part->vendor, $part->model],
            default => [$part->manufacturer->name, $part->title],
        };

        return Str::startsWith(mb_strtolower($title), mb_strtolower($maker)) ? $title : "$maker $title";
    }

    /** The id finds the part, the name after it is for people and search engines. */
    public static function slug(Model $part): string
    {
        return rtrim($part->getKey().'-'.Str::limit(Str::slug(self::name($part)), 80, ''), '-');
    }

    /** @param  array<string, int>  $build  ids of the build that the visitor is making, to come back to it */
    public static function url(Model $part, array $build = []): string
    {
        $slot = match (true) {
            $part instanceof Motherboard => 'board',
            $part instanceof Cpu => 'cpu',
            $part instanceof Memory => 'memory',
            $part instanceof StorageDevice => 'storage',
            $part instanceof Cooler => 'cooler',
            $part instanceof GraphicsCard => 'gpu',
            $part instanceof PowerSupply => 'psu',
            $part instanceof PcCase => 'case',
        };

        return route('part', ['kind' => array_search($slot, self::KINDS, true), 'part' => self::slug($part)] + $build);
    }

    /** @return array<string, string> only what is known */
    public static function specs(Model $part): array
    {
        $specs = match (true) {
            $part instanceof Motherboard => [
                'Socket' => $part->socket,
                'Chipset' => $part->chipset,
                'Size' => $part->form_factor,
                'Memory type' => $part->memory_type,
                'Memory slots' => $part->memory_slots,
                'Maximum memory' => $part->max_memory_gb ? "$part->max_memory_gb GB" : null,
            ],
            $part instanceof Cpu => [
                'Socket' => $part->socket,
                'Series' => $part->series,
                'Cores' => $part->cores,
                'Base clock' => $part->frequency,
                'Power' => $part->tdp,
                'L2 cache' => $part->l2,
                'L3 cache' => self::l3($part),
            ],
            $part instanceof Memory => [
                'Type' => $part->type,
                'Size' => $part->modules > 1 ? "$part->total_gb GB ($part->modules × $part->module_gb GB)" : $part->size,
                'Speed' => is_numeric($part->speed) ? "$part->speed MT/s" : $part->speed,
                'Timings' => $part->timing,
                'Voltage' => preg_match('/^([\d.\/]+)\s*v?$/i', (string) $part->voltage, $volts) ? "$volts[1] V" : $part->voltage,
                'Overclocking profiles' => implode(', ', array_filter(explode('/', str_ireplace('N/A', '', (string) $part->xmp_expo)))),
                'Chips' => $part->chip,
                'Chips are on' => ['SS' => 'One side', 'DS' => 'Both sides'][$part->ss_ds] ?? null,
            ],
            $part instanceof StorageDevice => [
                'Type' => $part->type,
                'Interface' => $part->interface,
                'Capacity' => $part->size,
            ],
            $part instanceof Cooler => [
                'Type' => ucfirst((string) $part->cooler_type),
                'Radiator' => self::unit($part->radiator_mm),
                'Radiator size' => $part->radiator_size_mm ? str_replace(' x ', ' × ', $part->radiator_size_mm).' mm' : null,
                'Height' => self::unit($part->height_mm),
                'Fans' => $part->fans,
                'Noise' => $part->noise_db ? "Up to $part->noise_db dB" : null,
                'Sockets' => $part->sockets,
            ],
            $part instanceof GraphicsCard => [
                'Chip' => $part->gpu,
                'Memory' => trim(($part->memory_gb ? "$part->memory_gb GB " : '').$part->memory_type),
                'Length' => $part->length_mm ? "$part->length_mm mm" : null,
                'Height' => $part->width_mm ? "$part->width_mm mm" : null,
                'Thickness' => $part->thickness_mm ? "$part->thickness_mm mm" : null,
                'Slots taken' => $part->slots,
                'Radiator' => $part->radiator_mm ? "$part->radiator_mm mm" : null,
                'Power connectors' => match ($part->power_connectors) {
                    null => 'Not stated',
                    'none' => 'None, powered by the slot',
                    'GC-HPWR' => 'GC-HPWR, on the motherboard',
                    default => str_replace(' x ', ' × ', $part->power_connectors),
                },
                'Recommended power supply' => $part->psu_w ? "$part->psu_w W" : null,
                'Power draw' => $part->tdp_w ? "$part->tdp_w W" : null,
                'Bus' => $part->bus,
            ],
            $part instanceof PowerSupply => [
                'Power' => self::unit($part->watts, 'W'),
                'Efficiency' => $part->efficiency ? "80 PLUS $part->efficiency" : null,
                'Format' => $part->form_factor,
                'ATX version' => $part->atx_version,
                'Cables' => ['full' => 'Detachable', 'semi' => 'Partly detachable', 'no' => 'Fixed'][$part->modular] ?? null,
                'Length' => self::unit($part->length_mm),
                'Graphics card, 16-pin' => $part->pcie_16pin && $part->pcie_16pin_w ? "$part->pcie_16pin, up to $part->pcie_16pin_w W" : self::count($part->pcie_16pin),
                'Graphics card, 8-pin' => self::count($part->pcie_8pin),
                'Processor' => self::count($part->cpu_connectors),
                'SATA' => self::count($part->sata),
                'Molex' => self::count($part->molex),
            ],
            $part instanceof PcCase => [
                'Type' => $part->case_type,
                'Motherboards' => $part->motherboards,
                'Longest graphics card' => self::limit($part, $part->max_gpu_mm),
                'Tallest processor cooler' => self::limit($part, $part->max_cooler_mm),
                'Longest power supply' => self::unit($part->max_psu_mm),
                'Power supply format' => $part->psu_form_factor,
                // "front 360, top 280"
                'Largest radiators' => $part->radiators === 'none' ? 'None' : ucfirst((string) preg_replace('/\d+/', '$0 mm', (string) $part->radiators)),
                'Expansion slots' => $part->expansion_slots,
                '3.5″ drives' => self::count($part->bays_35),
                'Size' => $part->size_mm ? str_replace(' x ', ' × ', $part->size_mm).' mm' : null,
            ],
        };

        return array_filter(array_map(fn ($value) => trim((string) $value), $specs), fn ($value) => ! in_array(strtoupper($value), ['', '-', 'N/A', 'NA'], true));
    }

    /** @return list<int|string|null> cells of a table of coolers, graphics cards, power supplies or cases, in the order of PartsCatalog::columns() */
    public static function cells(Model $part): array
    {
        return match (true) {
            $part instanceof Cooler => [ucfirst((string) $part->cooler_type), self::coolerSize($part), $part->fans, self::unit($part->noise_db, 'dB')],
            $part instanceof GraphicsCard => [$part->gpu, self::unit($part->memory_gb, 'GB'), self::unit($part->length_mm), self::unit($part->thickness_mm), self::unit($part->psu_w, 'W')],
            $part instanceof PowerSupply => [self::unit($part->watts, 'W'), $part->efficiency, $part->form_factor, self::unit($part->length_mm), self::cardConnectors($part)],
            $part instanceof PcCase => [self::largestBoard($part), self::limit($part, $part->max_gpu_mm), self::limit($part, $part->max_cooler_mm),
                $part->max_radiator_mm === 0 ? 'None' : self::unit($part->max_radiator_mm)],
        };
    }

    /** "360 mm radiator" or "155 mm tall" */
    public static function coolerSize(Cooler $cooler): ?string
    {
        return self::unit($cooler->radiator_mm, 'mm radiator') ?? self::unit($cooler->height_mm, 'mm tall');
    }

    private static function count(?int $number): ?string
    {
        return $number === 0 ? 'None' : $number;
    }

    private static function unit(int|float|null $value, string $unit = 'mm'): ?string
    {
        return $value ? "$value $unit" : null;
    }

    private static function limit(PcCase $case, ?float $value): ?string
    {
        return self::unit($value) ?? ($case->isOpen() ? 'No limit' : null);
    }

    /** "Up to E-ATX": the sizes are stored from the largest to the smallest. */
    private static function largestBoard(PcCase $case): ?string
    {
        $sizes = explode(', ', (string) $case->motherboards);

        return count($sizes) > 1 ? "Up to $sizes[0]" : $case->motherboards;
    }

    /** "1 × 16-pin, 4 × 8-pin" */
    public static function cardConnectors(PowerSupply $supply): ?string
    {
        $connectors = implode(', ', array_filter([
            $supply->pcie_16pin ? "$supply->pcie_16pin × 16-pin" : null,
            $supply->pcie_8pin ? "$supply->pcie_8pin × 8-pin" : null,
        ]));

        return $connectors ?: ($supply->pcie_16pin === 0 && $supply->pcie_8pin === 0 ? 'None' : null);
    }

    /** The BIOS version a processor needs; null if any will do or it is not known. */
    public static function bios(?string $version): ?string
    {
        return in_array(strtolower((string) $version), ['', 'all', 'n/a', '-'], true) ? null : $version;
    }

    /** Some lists of manufacturers give the L2 cache here: the same number twice, or less than 2 MB. */
    private static function l3(Cpu $cpu): ?string
    {
        return $cpu->l3 !== $cpu->l2 && stripos((string) $cpu->l3, 'MB') && (float) $cpu->l3 >= 2 ? $cpu->l3 : null;
    }
}
