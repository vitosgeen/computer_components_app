<?php

namespace App\Http\Controllers;

use App\Services\Builder\PartPage;
use App\Services\Prices\EbayOffers;
use App\Services\Prices\PartMatcher;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/** The offers on the page of a part. The page asks for them by itself (offers.js), so that it does not wait for eBay. */
class OfferController extends Controller
{
    private const PAUSE = 60;

    public function ebay(EbayOffers $ebay, string $kind, int $part): Response
    {
        $slot = PartPage::KINDS[$kind];
        $model = PartMatcher::KINDS[$slot];
        $part = $model::query()->when(method_exists($model, 'scopePickable'), fn ($query) => $query->pickable())->findOrFail($part);
        $offers = null;
        if ($ebay->known($slot, $part->id) || ! Cache::has('ebay-pause')) {
            try {
                $offers = $ebay->of($slot, $part->id);
            } catch (RuntimeException $e) {
                Log::warning('No offers: '.$e->getMessage());
                Cache::put('ebay-pause', true, self::PAUSE); // visitors do not wait for a shop that does not answer
            }
        }

        // nobody but us keeps the listings: eBay limits their age
        return response()->view(theme_path('frontend', 'partials.offers'), [
            'offers' => $offers,
            'part' => $part,
            'models' => $model::findMany(array_filter(array_column($offers ?? [], 'similar')))->keyBy('id'),
        ])
            ->header('Cache-Control', 'no-store')->header('X-Robots-Tag', 'noindex');
    }
}
