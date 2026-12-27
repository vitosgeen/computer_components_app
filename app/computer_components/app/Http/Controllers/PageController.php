<?php

namespace App\Http\Controllers;

use App\Models\Cooler;
use App\Models\Cpu;
use App\Models\GraphicsCard;
use App\Models\Manufacturer;
use App\Models\Memory;
use App\Models\Motherboard;
use App\Models\PcCase;
use App\Models\PowerSupply;
use App\Models\StorageDevice;
use App\Services\Builder\Build;
use App\Services\Builder\ChipFacts;
use App\Services\Builder\PartPage;
use App\Services\Builder\PartsCatalog;
use App\Services\Builder\PartSections;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class PageController extends Controller
{
    public function guides(): View
    {
        return view(theme_path('frontend', 'pages.guides'));
    }

    public function privacy(): View
    {
        return view(theme_path('frontend', 'pages.privacy'));
    }

    public function about(PartsCatalog $catalog): View
    {
        return view(theme_path('frontend', 'pages.about'), [
            'counts' => collect($this->counts($catalog))->map(fn (int $count, string $kind) => number_format($count).' '.PartPage::plural($kind).($kind === 'memory' ? ' modules' : ''))->join(', ', ' and '),
            'makers' => Manufacturer::shown()->whereIn('id', Motherboard::pickable()->select('manufacturer_id'))->orderBy('name')->pluck('name')->join(', ', ' and '),
            'updated' => $this->updated(),
        ]);
    }

    /** The site in short for AI assistants, https://llmstxt.org */
    public function llms(PartsCatalog $catalog): Response
    {
        $kinds = [];
        foreach ($this->counts($catalog) as $kind => $count) {
            $kinds[] = [ucfirst(PartPage::plural($kind)), PartSections::url(PartPage::KINDS[$kind]), number_format($count)];
        }

        // plain text: nothing in it comes from visitors
        return response(html_entity_decode(view(theme_path('frontend', 'llms'), ['kinds' => $kinds, 'updated' => $this->updated()])->render(), ENT_QUOTES))
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /** @return array<string, int> */
    private function counts(PartsCatalog $catalog): array
    {
        return array_map(fn (string $slot) => $catalog->query($slot, new Build)->count(), PartPage::KINDS);
    }

    /** When the parts were copied from the manufacturers' lists: the oldest of the kinds. */
    private function updated(): Carbon
    {
        return Carbon::parse(collect([Motherboard::class, Cpu::class, Memory::class, StorageDevice::class, GraphicsCard::class,
            Cooler::class, PowerSupply::class, PcCase::class])->map(fn (string $model) => $model::max('updated_at'))->filter()->min());
    }

    public function support(): View
    {
        return view(theme_path('frontend', 'pages.support'));
    }

    /** The power supply and the length of the cards with each chip. */
    public function gpuChart(PartSections $sections): View
    {
        $chips = ChipFacts::chart($sections);

        return view(theme_path('frontend', 'pages.gpu-chart'), ['chips' => $chips, 'cards' => $chips->flatten(1)->sum(fn (array $row) => $row[1]->count())]);
    }
}
