<?php

namespace App\Http\Controllers;

use App\Models\GraphicsCard;
use App\Models\Motherboard;
use App\Models\PcCase;
use App\Models\SavedBuild;
use App\Services\Builder\Build;
use App\Services\Builder\PartsCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Builds saved by visitors, without an account. Every one is public at once; an admin can delete it. */
class SavedBuildController extends Controller
{
    private const PER_PAGE = 24;

    /** What advertises: an address of a site, with or without http. */
    private const LINK = '~://|www\.|\b[\w-]+\.(com|net|org|info|biz|ru|ua|io|xyz|shop|store|top|site|online|club|link|me|co)\b~iu';

    public function index(): View
    {
        $builds = SavedBuild::latest('id')->paginate(self::PER_PAGE);

        abort_if($builds->currentPage() > $builds->lastPage(), 404);

        return view(theme_path('frontend', 'pages.builds'), ['builds' => $builds, 'photos' => $this->photos($builds->getCollection())]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $build = $this->build($request);
        if (! $build->canBeSaved()) {
            return redirect()->route('builder', $build->ids() + ['step' => 'summary']);
        }

        return view(theme_path('frontend', 'pages.build-new'), [
            'build' => $build,
            'names' => PartsCatalog::NAMES,
            'title' => mb_substr($build->cpu->name.($build->gpu ? " and {$build->gpu->gpu}" : ''), 0, 80),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $build = $this->build($request);
        if (! $build->canBeSaved()) {
            return redirect()->route('builder', $build->ids() + ['step' => 'summary']);
        }
        if ($request->filled('website')) { // people do not see this field, only bots fill it
            return redirect()->route('builds.index');
        }
        // 0 is "no link found"; false is broken UTF-8, which the database would not take
        $noLinks = fn (string $name, mixed $value, callable $fail) => preg_match(self::LINK, (string) $value) !== 0 ? $fail('Links are not allowed here.') : null;
        $input = $request->validate([
            'title' => ['bail', 'required', 'string', 'min:3', 'max:80', $noLinks],
            'comment' => ['bail', 'nullable', 'string', 'max:1000', $noLinks],
        ]);

        return redirect()->to(SavedBuild::publish($build, $input['title'], $input['comment'] ?? null)->url())->with('saved', true);
    }

    public function show(string $build): View|RedirectResponse
    {
        $saved = SavedBuild::findOrFail((int) $build);
        if ($build !== $saved->slug()) {
            return redirect()->to($saved->url(), 301);
        }

        return view(theme_path('frontend', 'pages.build'), ['saved' => $saved, 'build' => Build::fromIds($saved->ids()), 'names' => PartsCatalog::NAMES]);
    }

    public function destroy(int $build): RedirectResponse
    {
        SavedBuild::findOrFail($build)->delete();

        return redirect()->route('builds.index');
    }

    private function build(Request $request): Build
    {
        return Build::fromIds(array_map('intval', array_filter($request->only(Build::SLOTS), 'is_scalar')));
    }

    /** @return array<int, string> a photo for each build that has one: of its case, else of the graphics card or the board */
    private function photos(Collection $builds): array
    {
        $photos = [];
        foreach (['case' => PcCase::class, 'gpu' => GraphicsCard::class, 'board' => Motherboard::class] as $slot => $model) {
            $ids = $builds->mapWithKeys(fn (SavedBuild $build) => [$build->id => $build->ids()[$slot] ?? null])->filter();
            $parts = $model::pickable()->findMany($ids->unique())->keyBy('id');
            foreach ($ids as $build => $id) {
                $photos[$build] ??= $parts->get($id)?->thumbnail();
            }
        }

        return array_filter($photos);
    }
}
