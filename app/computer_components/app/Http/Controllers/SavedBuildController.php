<?php

namespace App\Http\Controllers;

use App\Models\GraphicsCard;
use App\Models\Motherboard;
use App\Models\PcCase;
use App\Models\SavedBuild;
use App\Services\Builder\Build;
use App\Services\Builder\PartsCatalog;
use App\Services\SocialCard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/**
 * Builds saved by visitors. Without an account every one is public at once, and only an admin can delete it. Those who
 * signed in can change, hide and delete theirs.
 */
class SavedBuildController extends Controller
{
    private const PER_PAGE = 24;

    /** In the session: the build whose parts its owner went to change in the builder. */
    private const CHANGING = 'changing_build';

    /** What advertises: an address of a site, with or without http. */
    private const LINK = '~://|www\.|\b[\w-]+\.(com|net|org|info|biz|ru|ua|io|xyz|shop|store|top|site|online|club|link|me|co)\b~iu';

    public function index(): View
    {
        $builds = SavedBuild::public()->latest('id')->paginate(self::PER_PAGE);

        abort_if($builds->currentPage() > $builds->lastPage(), 404);

        return view(theme_path('frontend', 'pages.builds'), ['builds' => $builds, 'photos' => $this->photos($builds->getCollection())]);
    }

    public function mine(Request $request): View
    {
        $builds = $request->user()->builds()->latest('id')->paginate(self::PER_PAGE);

        abort_if($builds->currentPage() > $builds->lastPage(), 404);

        return view(theme_path('frontend', 'pages.my-builds'), ['builds' => $builds, 'photos' => $this->photos($builds->getCollection())]);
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
            'changing' => $request->user()?->builds()->find($request->session()->get(self::CHANGING)),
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
        $text = $this->text($request);
        if ($request->filled('replace')) {
            $saved = $this->own($request, $request->integer('replace'));
            if (! $saved->change($text, $build)) {
                return $this->sameBuild();
            }
        } else {
            $saved = SavedBuild::publish($build, $text, $request->user());
        }
        $request->session()->forget(self::CHANGING);

        return redirect()->to($saved->url())->with('saved', $saved->wasRecentlyCreated ? 'new' : 'changed');
    }

    public function edit(Request $request, int $build): View
    {
        return view(theme_path('frontend', 'pages.build-edit'), ['saved' => $this->own($request, $build)]);
    }

    public function update(Request $request, int $build): RedirectResponse
    {
        $saved = $this->own($request, $build);

        return $saved->change($this->text($request)) ? redirect()->to($saved->url())->with('saved', 'changed') : $this->sameBuild();
    }

    /** Opens the parts in the builder; "Save build" there offers to change this build. */
    public function parts(Request $request, int $build): RedirectResponse
    {
        $saved = $this->own($request, $build);
        $request->session()->put(self::CHANGING, $saved->id);

        return redirect()->route('builder', Build::fromIds($saved->ids())->ids() + ['step' => 'summary']);
    }

    /** The picture that social networks show with the link. */
    public function card(SocialCard $card, string $build): Response
    {
        $saved = SavedBuild::public()->findOrFail((int) $build);

        $picture = Cache::store('file')->remember("build-card-$saved->id-{$saved->updated_at->timestamp}", now()->addDay(),
            fn () => $card->png($saved->title, array_map(fn (array $part) => $part['name'], $saved->parts)));

        // the address changes with the build
        return response($picture)
            ->header('Content-Type', 'image/png')->header('Cache-Control', 'public, max-age=86400');
    }

    public function show(Request $request, string $build): View|RedirectResponse
    {
        $saved = SavedBuild::findOrFail((int) $build);
        $isOwn = $saved->isOf($request->user());
        abort_if($saved->is_private && ! $isOwn, 404);
        if ($build !== $saved->slug()) {
            return redirect()->to($saved->url(), 301);
        }

        return view(theme_path('frontend', 'pages.build'), ['saved' => $saved, 'isOwn' => $isOwn, 'build' => Build::fromIds($saved->ids()), 'names' => PartsCatalog::NAMES]);
    }

    public function destroy(Request $request, int $build): RedirectResponse
    {
        $saved = SavedBuild::findOrFail($build);
        $isOwn = $saved->isOf($request->user());
        abort_unless($isOwn || $request->user()->can('admin'), $saved->is_private ? 404 : 403);
        $saved->delete();

        return redirect()->route($isOwn ? 'builds.mine' : 'builds.index');
    }

    private function own(Request $request, int $build): SavedBuild
    {
        abort_if($request->user() === null, 403);

        return $request->user()->builds()->findOrFail($build);
    }

    /** @return array{title: string, comment: ?string, is_private: bool} */
    private function text(Request $request): array
    {
        // 0 is "no link found"; false is broken UTF-8, which the database would not take
        $noLinks = fn (string $name, mixed $value, callable $fail) => preg_match(self::LINK, (string) $value) !== 0 ? $fail('Links are not allowed here.') : null;
        $input = $request->validate([
            'title' => ['bail', 'required', 'string', 'min:3', 'max:80', $noLinks],
            'comment' => ['bail', 'nullable', 'string', 'max:1000', $noLinks],
            'private' => ['nullable', 'boolean'],
        ]);

        return ['title' => $input['title'], 'comment' => $input['comment'] ?? null, 'is_private' => $request->user() !== null && $request->boolean('private')];
    }

    private function sameBuild(): RedirectResponse
    {
        return back()->withInput()->withErrors(['title' => 'You have already saved these parts with this title.']);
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
