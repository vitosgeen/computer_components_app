<?php

namespace App\Http\Controllers;

use App\Models\Cpu;
use App\Models\Memory;
use App\Models\Motherboard;
use App\Models\StorageDevice;
use App\Services\Builder\Build;
use App\Services\Builder\PartPage;
use App\Services\Builder\PartsCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** A page for each motherboard, processor, memory module and drive, with the parts it was tested with. */
class PartController extends Controller
{
    private const ROWS = 10;

    /** The builder is the catalogue of parts. */
    public function index(string $kind): RedirectResponse
    {
        return redirect()->route('builder', ['step' => PartPage::KINDS[$kind]]);
    }

    public function show(Request $request, PartsCatalog $catalog, string $kind, string $part): View|RedirectResponse
    {
        $slug = $part;
        $slot = PartPage::KINDS[$kind];
        $part = match ($slot) {
            'board' => Motherboard::pickable()->with('manufacturer'),
            'cpu' => Cpu::query(),
            'memory' => Memory::query(),
            'storage' => StorageDevice::query(),
        };
        $part = $part->findOrFail((int) $slug);
        $build = Build::fromIds(array_map('intval', array_filter($request->only(Build::SLOTS), 'is_scalar')));
        if ($slug !== PartPage::slug($part)) {
            return redirect()->to(PartPage::url($part, $build->ids()), 301);
        }

        return view(theme_path('frontend', 'pages.part'), [
            'slot' => $slot,
            'part' => $part,
            'build' => $build,
            'lists' => $this->lists($catalog, $slot, $part),
        ]);
    }

    /** @return array<string, array{parts: iterable, total: int, chipsets?: iterable}> the first parts it was tested with, by slot */
    private function lists(PartsCatalog $catalog, string $slot, $part): array
    {
        $alone = new Build(...[$slot => $part]);
        if ($slot !== 'board') {
            if ($slot !== 'cpu' && ! $part->boards_count) {
                return ['board' => ['parts' => [], 'total' => 0]];
            }
            $boards = $catalog->forSlot('board', $alone, [], page: 1);

            return ['board' => ['parts' => $boards['parts']->take(self::ROWS), 'total' => $boards['parts']->total(), 'chipsets' => $boards['options']['chipset']]];
        }

        $lists = ['cpu' => ['parts' => $part->cpus()->orderByDesc('cores')->orderBy('name')->limit(self::ROWS)->get(), 'total' => $part->cpus()->count()]];
        foreach (['memory' => $alone->hasMemoryList(), 'storage' => $alone->hasStorageList()] as $other => $hasList) {
            $parts = $hasList ? $catalog->forSlot($other, $alone, [], page: 1)['parts'] : null;
            $lists[$other] = ['parts' => $parts?->take(self::ROWS) ?? [], 'total' => $parts?->total() ?? 0];
        }

        return $lists;
    }
}
