<?php

namespace App\Http\Controllers;

use App\Models\Cpu;
use App\Models\Memory;
use App\Models\Motherboard;
use App\Models\StorageDevice;
use App\Services\Builder\Build;
use App\Services\Builder\ChipFacts;
use App\Services\Builder\ChipsetFacts;
use App\Services\Builder\CpuFacts;
use App\Services\Builder\PartPage;
use App\Services\Builder\PartsCatalog;
use App\Services\Builder\PartSections;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Lists of parts and a page for each part, with the parts it was tested with or, for the other kinds, parts like it. */
class PartController extends Controller
{
    private const ROWS = 10;

    /** Kinds that are not on motherboards' lists => the value that parts like each other share: filter => column. */
    private const ALIKE = ['cooler' => ['radiator' => 'radiator_mm'], 'gpu' => ['chip' => 'gpu'], 'psu' => ['watts' => 'watts'], 'case' => ['maker' => 'manufacturer_id']];

    /** All parts of a kind, or a section of them such as /motherboards/am5. */
    public function index(Request $request, PartsCatalog $catalog, PartSections $sections, string $kind, ?string $section = null): View|RedirectResponse
    {
        $slot = PartPage::KINDS[$kind];
        $slug = $section;
        $section = $slug === null ? null : $sections->of($slot)->get(strtolower($slug)) ?? abort(404);
        $input = array_map(fn ($value) => mb_substr(trim((string) $value), 0, 100), array_filter($request->query(), 'is_scalar'));
        if ($section && $slug !== $section->slug) {
            return redirect()->to(PartSections::url($slot, $section, $input), 301);
        }
        $asked = array_filter(array_intersect_key($input, ['q' => 1] + PartsCatalog::FILTERS[$slot]), fn ($value) => $value !== '');
        $build = new Build;
        $list = $catalog->forSlot($slot, $build, ($section ? [$section->filter => $section->value] : []) + $asked, sort: $input['sort'] ?? '');
        $filters = $list['filters'];
        if (! $section && ($same = $sections->matching($slot, $filters))) {
            return redirect()->to(PartSections::url($slot, $same, array_filter(['sort' => $list['sort'], 'page' => $input['page'] ?? null])));
        }
        abort_if($list['parts']->currentPage() > $list['parts']->lastPage(), 404);

        // the page of processors for the socket of the boards and the other way round
        $other = ['board' => 'cpu', 'cpu' => 'board'][$slot] ?? null;
        $twin = $other && $section?->filter === 'socket' ? $sections->of($other)->get($section->slug) : null;
        $plain = count($filters) === ($section ? 1 : 0);

        // they stay when the list is filtered, so that the page does not jump
        $facts = $slot === 'gpu' && $section?->filter === 'chip' && $list['parts']->onFirstPage() ? ChipFacts::of($section->value) : null;
        $chipset = $slot === 'board' && $section?->filter === 'chipset' && $list['parts']->onFirstPage() ? ChipsetFacts::of($section->value) : null;

        return view(theme_path('frontend', 'pages.parts'), $list + [
            'kind' => ucfirst(PartPage::plural($kind)),
            'step' => $slot,
            'build' => $build,
            'section' => $section,
            'sections' => $sections->of($slot),
            'heading' => match (true) {
                $section === null => ucfirst(PartPage::plural($kind)),
                $section->filter === 'fits' => "Cases for $section->name motherboards",
                default => "$section->name ".PartPage::plural($kind),
            },
            'about' => $sections->about($slot, $section, $plain ? $list['parts']->total() : ($section->count ?? $catalog->query($slot, $build)->count())),
            'twin' => $twin ? [$other, $twin] : null,
            'indexed' => ! $asked && ($input['sort'] ?? '') === '',
            'facts' => $facts,
            'chipset' => $chipset,
            'forBoards' => $chipset ? ['cpu' => $sections->of('cpu'), 'memory' => $sections->of('memory')] : [],
            'supplies' => $facts ? $sections->of('psu') : null,
            'showAll' => false,
            'names' => PartsCatalog::NAMES,
            'columns' => PartsCatalog::columns($slot, $build),
            // a link to the list with these filters and order; null takes a value away
            'link' => function (array $changes) use ($slot, $section) {
                $changes = array_filter($changes, fn ($value) => $value !== null);
                $stays = $section && PartSections::same($section, $changes);

                return PartSections::url($slot, $stays ? $section : null, $stays ? array_diff_key($changes, [$section->filter => 1]) : $changes);
            },
        ]);
    }

    public function show(Request $request, PartsCatalog $catalog, PartSections $sections, string $kind, string $part): View|RedirectResponse
    {
        $slug = $part;
        $slot = PartPage::KINDS[$kind];
        $part = match ($slot) {
            'board' => Motherboard::pickable()->with('manufacturer'),
            'cpu' => Cpu::query(),
            'memory' => Memory::query(),
            'storage' => StorageDevice::query(),
            default => $catalog->query($slot, new Build),
        };
        $part = $part->findOrFail((int) $slug);
        $build = Build::fromIds(array_map('intval', array_filter($request->only(Build::SLOTS), 'is_scalar')));
        if ($slug !== PartPage::slug($part)) {
            return redirect()->to(PartPage::url($part, $build->ids()), 301);
        }

        $facts = $slot === 'cpu' ? CpuFacts::of($part) : null;

        return view(theme_path('frontend', 'pages.part'), [
            'facts' => $facts,
            'factSections' => $facts ? ['board' => $sections->of('board'), 'memory' => $sections->of('memory')] : [],
            'slot' => $slot,
            'part' => $part,
            'section' => $sections->matching($slot, match (true) {
                isset(self::ALIKE[$slot]) => array_map(fn (string $column) => (string) $part->$column, self::alike($slot, $part)),
                $slot === 'memory' => ['type' => $part->type],
                default => ['socket' => $part->socket],
            }),
            'build' => $build,
            'lists' => $this->lists($catalog, $slot, $part),
        ]);
    }

    /** An air cooler has no radiator. */
    private static function alike(string $slot, $part): array
    {
        return $slot === 'cooler' && ! $part->radiator_mm ? ['type' => 'cooler_type'] : self::ALIKE[$slot];
    }

    /** @return array<string, array{parts: iterable, total: int, chipsets?: iterable}> the first parts it was tested with, by slot */
    private function lists(PartsCatalog $catalog, string $slot, $part): array
    {
        if (isset(self::ALIKE[$slot])) {
            $column = current(self::alike($slot, $part));
            if ($part->$column === null) {
                return [$slot => ['total' => 0, 'parts' => []]];
            }
            $like = $catalog->query($slot, new Build)->where($column, $part->$column)->whereKeyNot($part->id);

            return [$slot => ['total' => $like->count(), 'parts' => $like->when(in_array($slot, ['gpu', 'psu'], true), fn ($query) => $query->orderByRaw('length_mm is null')->orderBy('length_mm'))
                ->orderBy('name')->limit(self::ROWS)->get()]];
        }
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
