<?php

namespace App\Http\Controllers;

use App\Models\Cpu;
use App\Models\Manufacturer;
use App\Models\Memory;
use App\Models\Motherboard;
use App\Models\StorageDevice;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        return view(theme_path('frontend', 'pages.home'), [
            'manufacturers' => Manufacturer::shown()->orderBy('name')->get(),
            'examples' => array_map(fn (array $example) => $example + ['url' => $this->exampleUrl($example)], config('builder.examples')),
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
        ]));
    }
}
