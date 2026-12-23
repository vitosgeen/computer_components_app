<?php

namespace App\Services\Builder;

use App\Models\Cpu;
use App\Models\GraphicsCard;
use App\Models\Memory;
use App\Models\Motherboard;
use App\Models\StorageDevice;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** What the page of one part needs: its address, name and specifications. */
class PartPage
{
    /** First part of the address => kind of part; those in Build::SLOTS can be put in a build. */
    public const KINDS = ['motherboards' => 'board', 'processors' => 'cpu', 'memory' => 'memory', 'drives' => 'storage',
        'graphics-cards' => 'gpu'];

    /** "graphics cards", as in a heading or the menu */
    public static function plural(string $kind): string
    {
        return str_replace('-', ' ', $kind);
    }

    public static function name(Model $part): string
    {
        [$maker, $title] = match (true) {
            $part instanceof Motherboard, $part instanceof GraphicsCard => [$part->manufacturer->name, $part->title],
            $part instanceof Cpu => [$part->brand, $part->name],
            $part instanceof Memory => [$part->vendor, $part->part_number],
            $part instanceof StorageDevice => [$part->vendor, $part->model],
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
            $part instanceof GraphicsCard => 'gpu',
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
        };

        return array_filter(array_map(fn ($value) => trim((string) $value), $specs), fn ($value) => ! in_array(strtoupper($value), ['', '-', 'N/A', 'NA'], true));
    }

    /** @return array<int, ?string> cells of a table, in the order of PartsCatalog::columns() */
    public static function gpuCells(GraphicsCard $card): array
    {
        $unit = fn (int|float|null $value, string $unit) => $value ? "$value $unit" : null;

        return [$card->gpu, $unit($card->memory_gb, 'GB'), $unit($card->length_mm, 'mm'), $unit($card->thickness_mm, 'mm'), $unit($card->psu_w, 'W')];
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
