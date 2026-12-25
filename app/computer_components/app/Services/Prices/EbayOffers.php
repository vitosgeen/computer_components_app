<?php

namespace App\Services\Prices;

use Illuminate\Support\Facades\Cache;

/**
 * Listings of one part on eBay. They are asked for when somebody looks at the part and are not kept in the prices table:
 * eBay wants listings no older than 6 hours and shown apart from other shops, https://developer.ebay.com/join/api-license-agreement
 */
class EbayOffers
{
    private const SHOWN = 3;

    // listings cheaper than this share of the middle one are usually a box, a spare part or a trick
    private const SUSPICIOUS = 0.5;

    // the same among different models, whose prices differ more
    private const SUSPICIOUS_MODEL = 0.2;

    // words of listings that sell something else than the new part itself
    private const NOT_THE_PART = ['only', 'empty', 'parts', 'repair', 'broken', 'faulty', 'defective', 'untested', 'used', 'refurbished',
        'replacement', 'lot', 'pack', 'single', 'stick', 'bundle', 'combo', 'motherboard', 'processor', 'enclosure', 'adapter', 'laptop', 'read'];

    public function __construct(private Ebay $ebay) {}

    /** The number changes together with the fields of an offer. */
    private static function key(string $kind, int $id): string
    {
        return "ebay-offers-2-$kind-$id";
    }

    /** Whether the offers are at hand and eBay will not be asked. */
    public function known(string $kind, int $id): bool
    {
        return Cache::has(self::key($kind, $id));
    }

    /**
     * The part itself from the USA, else from any country, else other models of the maker that may replace it ("similar" is the id of the model).
     *
     * @return list<array{title: string, price: float, shipping: ?float, url: string, country: string, similar: ?int}> the cheapest first, then those with unknown shipping
     */
    public function of(string $kind, int $id): array
    {
        return Cache::remember(self::key($kind, $id), now()->addHours(config('shops.ebay.keep_hours')), function () use ($kind, $id) {
            $matcher = new PartMatcher($kind);
            $words = $matcher->searchWords($id);

            if ($words === null) {
                return [];
            }
            $isThePart = fn (string $title) => in_array($id, $matcher->findInTitle($title), true);

            return $this->choose($kind, $this->ebay->search($words), $isThePart)
                ?: $this->choose($kind, $this->ebay->search($matcher->shortWords($id), false), $isThePart)
                ?: $this->similar($kind, $id, $matcher);
        });
    }

    private function similar(string $kind, int $id, PartMatcher $matcher): array
    {
        $words = $matcher->alikeWords($id);
        $alike = $words === null ? [] : $matcher->alikeTo($id);
        if ($alike === []) {
            return [];
        }
        $listings = [];
        foreach ($this->ebay->search($words, false) as $item) {
            $found = $matcher->findInTitle((string) ($item['title'] ?? ''));
            if ($found && ! array_diff($found, $alike)) { // it may not be a board for another memory as well
                $listings[min($found)][] = $item;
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
