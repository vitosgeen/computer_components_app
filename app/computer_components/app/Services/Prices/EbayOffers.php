<?php

namespace App\Services\Prices;

use App\Models\Memory;
use App\Models\PcCase;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

/**
 * Listings of one part on eBay. They are asked for when somebody looks at the part and are not kept in the prices table:
 * eBay wants listings no older than 6 hours and shown apart from other shops, https://developer.ebay.com/join/api-license-agreement
 */
class EbayOffers
{
    private const SHOWN = 3;

    // more pages of a group add almost nothing
    private const GROUP_PAGES = 3;

    // listings cheaper than this share of the middle one are usually a box, a spare part or a trick
    private const SUSPICIOUS = 0.5;

    // the same among different models, whose prices differ more
    private const SUSPICIOUS_MODEL = 0.2;

    // words of listings that sell something else than the new part itself
    private const NOT_THE_PART = ['only', 'empty', 'parts', 'repair', 'broken', 'faulty', 'defective', 'untested', 'used', 'refurbished',
        'replacement', 'lot', 'pack', 'single', 'stick', 'bundle', 'combo', 'motherboard', 'processor', 'enclosure', 'adapter', 'laptop', 'read'];

    // of a listing, by eBay's names
    private const USED_FIELDS = ['title', 'price', 'shippingOptions', 'itemWebUrl', 'itemAffiliateWebUrl', 'itemLocation', 'itemGroupType'];

    // the makers whose cases we know
    private const CASE_SEARCHES = ['msi tower case', 'msi mag case', 'msi mpg case', 'gigabyte case tower', 'asus case tower', 'asus rog case'];

    public function __construct(private Ebay $ebay) {}

    /** The number changes together with the fields of an offer. */
    private static function key(string $kind, int $id): string
    {
        return "ebay-offers-3-$kind-$id";
    }

    private static function listKey(string $kind, int $id): string
    {
        return "ebay-list-1-$kind-$id";
    }

    /** An open list keeps the prices for half an hour more (prices.js). */
    private static function keptUntil(): Carbon
    {
        return now()->addHours(config('shops.ebay.keep_hours'))->subMinutes(30);
    }

    /** Whether the offers are at hand and eBay will not be asked. */
    public function known(string $kind, int $id): bool
    {
        return Cache::has(self::key($kind, $id));
    }

    /**
     * The part itself from the USA, else from any country, else other models of the maker that may replace it ("similar" is the id of the model,
     * or true when it is not known).
     *
     * @return list<array{title: string, price: float, shipping: ?float, url: string, country: string, similar: int|true|null}> the cheapest first, then those with unknown shipping
     */
    public function of(string $kind, int $id): array
    {
        $until = self::keptUntil();

        return Cache::remember(self::key($kind, $id), function () use (&$until) {
            return $until;
        }, function () use ($kind, $id, &$until) {
            $matcher = new PartMatcher($kind);
            $words = $matcher->searchWords($id);

            if ($words === null) {
                return [];
            }
            $isThePart = fn (string $title) => in_array($id, $matcher->findInTitle($title), true);

            return $this->choose($kind, $this->ebay->search($words), $isThePart)
                ?: $this->choose($kind, $this->ebay->search($matcher->shortWords($id), false), $isThePart)
                ?: ($kind === 'memory' ? $this->sameMemory($id, $matcher, $until) : [])
                ?: ($kind === 'case' ? $this->similarCases($id, $matcher, $until) : [])
                ?: (($alike = $matcher->alikeTo($id)) && ($group = $matcher->alikeWords($id)) !== null
                    ? $this->similar($kind, $this->recognize($this->ebay->search($group, false), $matcher), $alike) : []);
        });
    }

    /** Whether inList() has its answer at hand. */
    public function knownInList(string $kind, int $id): bool
    {
        return $this->known($kind, $id) || Cache::has(self::listKey($kind, $id));
    }

    /**
     * The same as of() for a row of a list, with few requests: one search for the maker and the chipset answers for all such boards at
     * once. It misses little that a search for the part itself would find. Kinds without such groups are searched for one by one.
     *
     * @throws LockTimeoutException when another search for the group takes too long
     */
    public function inList(string $kind, int $id): array
    {
        $ready = fn () => Cache::get(self::key($kind, $id)) ?? Cache::get(self::listKey($kind, $id));
        if (($offers = $ready()) !== null) {
            return $offers;
        }
        $matcher = new PartMatcher($kind);
        $words = $matcher->alikeWords($id);
        if ($words === null) {
            return $this->of($kind, $id);
        }

        // the rows of a list ask at the same moment: one of them searches, the others wait for its answer
        return Cache::lock('ebay-group-'.md5("$kind $words"), 60)->block(20, function () use ($ready, $kind, $id, $matcher, $words) {
            if (($offers = $ready()) !== null) {
                return $offers;
            }
            if (Cache::has('ebay-pause')) {
                throw new RuntimeException('eBay did not answer the search before this one');
            }
            $all = $this->ofGroup($kind, $matcher->groupOf($id), $matcher, $words);
            $keys = array_map(fn (int $part) => self::listKey($kind, $part), array_keys($all));
            Cache::putMany(array_combine($keys, $all), self::keptUntil());

            return $all[$id];
        });
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, list<array>> the cheapest offer of each part, or those of the similar ones
     */
    private function ofGroup(string $kind, array $ids, PartMatcher $matcher, string $words): array
    {
        $found = [];
        for ($page = 1; $page <= self::GROUP_PAGES; $page++) {
            $items = $this->ebay->search($words, false, $page);
            array_push($found, ...$this->recognize($items, $matcher));
            if (count($items) < Ebay::PER_PAGE) {
                break;
            }
        }
        $isUsa = fn (array $item) => ($item['itemLocation']['country'] ?? '') === 'US';
        $all = [];
        foreach ($ids as $id) {
            $items = array_column(array_filter($found, fn (array $one) => in_array($id, $one['parts'], true)), 'item');
            $offers = $this->choose($kind, array_filter($items, $isUsa), fn () => true) ?: $this->choose($kind, $items, fn () => true);
            $all[$id] = array_slice($offers ?: $this->similar($kind, $found, $matcher->alikeTo($id)), 0, 1);
        }

        return $all;
    }

    /** @return list<array{item: array, parts: list<int>}> the listings that are surely of our parts */
    private function recognize(array $items, PartMatcher $matcher): array
    {
        $found = array_map(fn (array $item) => ['item' => $item, 'parts' => $matcher->findInTitle((string) ($item['title'] ?? ''))], $items);

        return array_values(array_filter($found, fn (array $one) => $one['parts'] !== []));
    }

    /**
     * Memory of the same maker, type, size of a module and speed. Its model need not be known to us.
     *
     * @param  Carbon  $until  how long the listings may be kept
     */
    private function sameMemory(int $id, PartMatcher $matcher, Carbon &$until): array
    {
        $specs = MemorySpecs::of(Memory::findOrFail($id));
        if ($specs === null) {
            return [];
        }
        // many modules differ only by the size or the timing, so one search is enough for all of them
        $items = $this->shared('ebay-memory-2-'.md5($specs->words()), $until, function () use ($specs) {
            $found = [];
            for ($page = 1; $page <= 2; $page++) {
                $items = $this->ebay->search($specs->words(), false, $page);
                array_push($found, ...array_filter($items, fn (array $item) => MemorySpecs::inTitle((string) ($item['title'] ?? '')) !== null));
                if (count($items) < Ebay::PER_PAGE) {
                    break;
                }
            }

            return $found;
        });
        // the search for the part number may miss a listing that this one finds
        if ($exact = $this->choose('memory', $items, fn (string $title) => in_array($id, $matcher->findInTitle($title), true))) {
            return $exact;
        }
        $isLike = fn (string $title) => $specs->isMadeBy($title) && MemorySpecs::inTitle($title)?->isLike($specs);
        $offers = $specs->modules === null ? [] // a kit of as many modules is better than one module
            : $this->choose('memory', $items, fn (string $title) => $isLike($title) && MemorySpecs::inTitle($title)->modules === $specs->modules);

        return array_map(fn (array $offer) => ['similar' => $matcher->findInTitle($offer['title'])[0] ?? true] + $offer,
            $offers ?: $this->choose('memory', $items, $isLike));
    }

    /** Cases of any maker that take about the same parts. We know few makers, so the same searches answer for all cases. */
    private function similarCases(int $id, PartMatcher $matcher, Carbon &$until): array
    {
        $alike = SimilarCases::to(PcCase::findOrFail($id));
        $found = $this->recognize($this->shared('ebay-cases-1', $until, function () use ($matcher) {
            $found = [];
            foreach (self::CASE_SEARCHES as $words) {
                array_push($found, ...array_column($this->recognize($this->ebay->search($words, false), $matcher), 'item'));
            }

            // the searches find the same ones, with other words after "?" in the link
            return collect($found)->unique(fn (array $item) => strtok((string) ($item['itemWebUrl'] ?? ''), '?'))->values()->all();
        }), $matcher);
        $exact = array_column(array_filter($found, fn (array $one) => in_array($id, $one['parts'], true)), 'item');

        return $this->choose('case', $exact, fn () => true) ?: $this->similar('case', $found, $alike);
    }

    /**
     * Listings that answer for many parts, searched for once.
     *
     * @param  Carbon  $until  gets the time until which they may be kept
     * @param  callable(): list<array>  $search
     *
     * @throws LockTimeoutException when another search for them takes too long
     */
    private function shared(string $key, Carbon &$until, callable $search): array
    {
        [$items, $keptUntil] = Cache::get($key) ?? Cache::lock("$key-lock", 120)->block(20, function () use ($key, $search) {
            if ($ready = Cache::get($key)) {
                return $ready;
            }
            if (Cache::has('ebay-pause')) {
                throw new RuntimeException('eBay did not answer the search before this one');
            }
            $keptUntil = self::keptUntil();
            $found = [array_map(fn (array $item) => Arr::only($item, self::USED_FIELDS), $search()), $keptUntil->getTimestamp()]; // the cache gives no objects back
            Cache::put($key, $found, $keptUntil);

            return $found;
        });
        $until = Carbon::createFromTimestamp($keptUntil);

        return $items;
    }

    /** @param  list<int>  $alike */
    private function similar(string $kind, array $found, array $alike): array
    {
        $listings = [];
        foreach ($found as ['item' => $item, 'parts' => $parts]) {
            if (! array_diff($parts, $alike)) { // it may not be a board for another memory as well
                $listings[min($parts)][] = $item;
            }
        }
        $offers = [];
        foreach ($listings as $model => $items) {
            foreach (array_slice($this->choose($kind, $items, fn () => true), 0, 1) as $offer) {
                $offers[] = ['similar' => $model] + $offer;
            }
        }

        return $this->cheapest($this->withoutSuspicious($offers, self::SUSPICIOUS_MODEL));
    }

    /** @param  callable(string): bool  $isThePart */
    private function choose(string $kind, array $items, callable $isThePart): array
    {
        $offers = [];
        $wrong = array_diff([...self::NOT_THE_PART, ...in_array($kind, ['memory', 'storage'], true) ? ['equivalent', 'compatible', 'for'] : []],
            $kind === 'cpu' ? ['processor'] : [], $kind === 'board' ? ['motherboard'] : []);
        foreach ($items as $item) {
            $title = (string) ($item['title'] ?? '');
            $url = ($item['itemAffiliateWebUrl'] ?? '') ?: ($item['itemWebUrl'] ?? '');
            $price = (float) ($item['price']['value'] ?? 0);
            if ($price <= 0 || ($item['price']['currency'] ?? '') !== 'USD' || ! str_starts_with($url, 'https://')
                || isset($item['itemGroupType']) // several variants, the price is of an unknown one
                || preg_match('/^\W*\d+\s*(x|pcs)\b/i', $title) // "2x ...": several at once
                || (in_array($kind, ['memory', 'storage'], true) && preg_match('/ \+ |\b([2-9]|\d\d)\s*(x(?!\s*\d)|pcs)\b/i', $title))
                || array_intersect(preg_split('/[^a-z]+/', strtolower($title)), $wrong) || ! $isThePart($title)) {
                continue;
            }
            $cost = $item['shippingOptions'][0]['shippingCost'] ?? [];
            $shipping = ($cost['currency'] ?? '') === 'USD' ? $cost['value'] ?? null : null;
            $offers[] = ['title' => $title, 'price' => $price, 'shipping' => $shipping === null ? null : (float) $shipping, 'url' => $url,
                'country' => (string) ($item['itemLocation']['country'] ?? ''), 'similar' => null];
        }

        return $this->cheapest($this->withoutSuspicious($offers));
    }

    private function withoutSuspicious(array $offers, float $share = self::SUSPICIOUS): array
    {
        $middle = count($offers) < 3 ? 0 : collect($offers)->median('price'); // one of two tells nothing about the other

        return array_filter($offers, fn (array $offer) => $offer['price'] >= $middle * $share);
    }

    private function cheapest(array $offers): array
    {
        return collect($offers)->sortBy(fn (array $offer) => [$offer['shipping'] === null, $offer['price'] + $offer['shipping']])->take(self::SHOWN)->values()->all();
    }
}
