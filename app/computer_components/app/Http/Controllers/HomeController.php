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
use App\Services\Builder\PartPage;
use App\Services\Builder\PartsCatalog;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(PartsCatalog $catalog): View
    {
        return view(theme_path('frontend', 'pages.home'), [
            'manufacturers' => Manufacturer::shown()->orderBy('name')->get(),
            'examples' => array_map(fn (array $example) => $example + ['url' => $this->exampleUrl($example)], config('builder.examples')),
            'kinds' => array_map(fn (string $slot) => $catalog->query($slot, new Build)->count(), PartPage::KINDS),
        ]);
    }

    /** The example opened in the builder. Parts that are not in the database are left for the visitor to choose. */
    private function exampleUrl(array $example): string
    {
        return route('builder', array_filter([
            'cpu' => Cpu::where('key', $example['cpu'])->value('id'),
            'board' => Motherboard::pickable()->where('link', $example['board'])->value('id'),
            'memory' => Memory::where('key', $example['memory'])->value('id'),
            'storage' => StorageDevice::where('key', $example['storage'])->value('id'),
            'cooler' => Cooler::pickable()->where('link', $example['cooler'])->value('id'),
            'gpu' => GraphicsCard::pickable()->where('link', $example['gpu'])->value('id'),
            'psu' => PowerSupply::pickable()->where('link', $example['psu'])->value('id'),
            'case' => PcCase::pickable()->where('link', $example['case'])->value('id'),
        ]));
    }
}
