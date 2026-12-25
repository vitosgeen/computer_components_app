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

    // words of listings that sell something else than the new part itself
    private const NOT_THE_PART = ['only', 'empty', 'parts', 'repair', 'broken', 'faulty', 'defective', 'untested', 'used', 'refurbished',
        'replacement', 'lot', 'pack', 'single', 'stick', 'bundle', 'combo', 'motherboard', 'processor', 'enclosure', 'adapter', 'laptop', 'read'];

    public function __construct(private Ebay $ebay) {}

    /** Whether the offers are at hand and eBay will not be asked. */
    public function known(string $kind, int $id): bool
    {
        return Cache::has("ebay-offers-$kind-$id");
    }

    /** @return list<array{title: string, price: float, shipping: ?float, url: string}> the cheapest first, then those with unknown shipping */
    public function of(string $kind, int $id): array
    {
        return Cache::remember("ebay-offers-$kind-$id", now()->addHours(config('shops.ebay.keep_hours')), function () use ($kind, $id) {
            $matcher = new PartMatcher($kind);
            $words = $matcher->searchWords($id);

            return $words === null ? [] : $this->choose($kind, $this->ebay->search($words),
                fn (string $title) => in_array($id, $matcher->findInTitle($title), true));
        });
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
            $offers[] = ['title' => $title, 'price' => $price, 'shipping' => $shipping === null ? null : (float) $shipping, 'url' => $url];
        }
        $middle = count($offers) < 3 ? 0 : collect($offers)->median('price'); // one of two tells nothing about the other

        return collect($offers)->filter(fn (array $offer) => $offer['price'] >= $middle * self::SUSPICIOUS)
            ->sortBy(fn (array $offer) => [$offer['shipping'] === null, $offer['price'] + $offer['shipping']])->take(self::SHOWN)->values()->all();
    }
}
