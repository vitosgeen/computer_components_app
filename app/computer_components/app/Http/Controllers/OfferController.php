<?php

namespace App\Http\Controllers;

use App\Services\Builder\PartPage;
use App\Services\Prices\Ebay;
use App\Services\Prices\EbayOffers;
use App\Services\Prices\PartMatcher;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/** The offers on the page of a part and the prices in the lists. The pages ask for them by themselves (offers.js, prices.js), so that they do not wait for eBay. */
class OfferController extends Controller
{
    private const PAUSE = 60;

    public function ebay(EbayOffers $ebay, string $kind, int $part): Response
    {
        $part = $this->part($kind, $part);
        $offers = $this->offers($kind, $part, $ebay->known(...), $ebay->of(...));

        return $this->answer('partials.offers', [
            'offers' => $offers,
            'part' => $part,
            'models' => $part::findMany(array_filter(array_column($offers ?? [], 'similar'), is_int(...)))->keyBy('id'),
        ]);
    }

    /** The price of the cheapest offer for a row of a list; empty when eBay is not asked. */
    public function price(EbayOffers $offers, Ebay $ebay, string $kind, int $part): Response
    {
        return $this->answer('partials.price', [
            'offers' => $this->offers($kind, $this->part($kind, $part), $offers->knownInList(...), $offers->inList(...),
                mayAsk: $ebay->requestsToday() < config('shops.ebay.requests_in_lists')),
        ]);
    }

    private function part(string $kind, int $id): Model
    {
        $model = PartMatcher::KINDS[PartPage::KINDS[$kind]];

        return $model::query()->when(method_exists($model, 'scopePickable'), fn ($query) => $query->pickable())->findOrFail($id);
    }

    /** @return ?list<array> null when eBay could not be asked */
    private function offers(string $kind, Model $part, callable $isKnown, callable $find, bool $mayAsk = true): ?array
    {
        $slot = PartPage::KINDS[$kind];
        if (! $isKnown($slot, $part->id) && (! $mayAsk || Cache::has('ebay-pause'))) {
            return null;
        }
        try {
            return $find($slot, $part->id);
        } catch (LockTimeoutException) {
            return null; // eBay is slow, but it may still answer
        } catch (RuntimeException $e) {
            Log::warning('No offers: '.$e->getMessage());
            Cache::put('ebay-pause', true, self::PAUSE); // visitors do not wait for a shop that does not answer

            return null;
        }
    }

    /** Nobody but us keeps the listings: eBay limits their age. */
    private function answer(string $view, array $data): Response
    {
        return response()->view(theme_path('frontend', $view), $data)
            ->header('Cache-Control', 'no-store')->header('X-Robots-Tag', 'noindex');
    }
}
