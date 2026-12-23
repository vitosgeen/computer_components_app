<?php

namespace App\Http\Controllers;

use App\Services\Builder\Build;
use App\Services\Builder\PartsCatalog;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Picking parts that go together. The whole build is in the URL, so a link to it can be shared. */
class BuilderController extends Controller
{
    public function show(Request $request, PartsCatalog $catalog): View
    {
        $input = array_map(fn ($value) => mb_substr(trim((string) $value), 0, 100), array_filter($request->query(), 'is_scalar'));
        $build = Build::fromIds(array_map('intval', array_intersect_key($input, array_flip(Build::SLOTS))));

        $step = $input['step'] ?? '';
        if (! in_array($step, [...Build::SLOTS, 'summary'], true)) {
            $step = $build->nextSlot() ?? 'summary';
        }
        $filters = array_filter(
            array_intersect_key($input, ['q' => 1] + ($step === 'memory' || ($step === 'board' && ($build->memory || $build->storage)) ? ['all' => 1] : []) + (PartsCatalog::FILTERS[$step] ?? [])), fn ($value) => $value !== '');

        $showAll = ($filters['all'] ?? '') === '1'; // parts that are not on the lists for the rest of the build too
        unset($filters['all']);

        return view(theme_path('frontend', 'pages.builder'), array_merge([
            'build' => $build,
            'step' => $step,
            'filters' => $filters,
            'showAll' => $showAll,
            'names' => array_intersect_key(PartsCatalog::NAMES, array_flip(Build::SLOTS)),
            'columns' => PartsCatalog::columns($step, $build),
            // a link to the builder with this build and some changes; null takes a part or a value away
            'link' => fn (array $changes) => route('builder', array_filter([...$build->ids(), ...$changes], fn ($value) => $value !== null)),
        ], $step === 'summary' ? [] : $catalog->forSlot($step, $build, $filters, $showAll, $input['sort'] ?? '')));
    }
}
