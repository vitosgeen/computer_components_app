<?php

namespace App\Services\Prices;

use Generator;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use RuntimeException;
use Throwable;

/** Reads products of Best Buy, https://bestbuyapis.github.io/api-documentation/ */
class BestBuy
{
    private const PAGE = 100; // the most the API gives at once

    /**
     * New products of a category that have a price.
     *
     * @return Generator<array{sku: string, name: string, maker: string, model: string, price: float, url: string, in_stock: bool}>
     */
    public function products(string $category): Generator
    {
        $cursor = '*';
        do {
            $page = $this->page($category, $cursor);
            foreach ($page['products'] as $product) {
                $url = ($product['affiliateUrl'] ?? '') ?: ($product['url'] ?? '');
                if ($url && ($product['salePrice'] ?? 0) > 0 && strtolower($product['condition'] ?? 'new') === 'new') {
                    yield [
                        'sku' => (string) $product['sku'],
                        'name' => (string) $product['name'],
                        'maker' => (string) ($product['manufacturer'] ?? ''),
                        'model' => (string) ($product['modelNumber'] ?? ''),
                        'price' => (float) $product['salePrice'],
                        'url' => $url,
                        'in_stock' => (bool) ($product['onlineAvailability'] ?? false),
                    ];
                }
            }
            $last = $cursor;
            $cursor = $page['nextCursorMark'] ?? $last;
        } while ($page['products'] !== [] && $cursor !== $last);
    }

    private function page(string $category, string $cursor): array
    {
        $key = config('shops.bestbuy.key') ?: throw new RuntimeException('BESTBUY_API_KEY is not set');
        Sleep::for(250)->milliseconds(); // a few requests a second are allowed
        try {
            $page = Http::acceptJson()->timeout(60)->retry(3, 2000)
                ->get(config('shops.bestbuy.url')."/products(categoryPath.id=$category)", [
                    'format' => 'json',
                    'show' => 'sku,name,manufacturer,modelNumber,salePrice,condition,onlineAvailability,url,affiliateUrl',
                    'pageSize' => self::PAGE,
                    'cursorMark' => $cursor,
                    'apiKey' => $key,
                ])->throw()->json();
        } catch (Throwable $e) {
            // without the original exception: its text may have the address with the key, and it would get into the log
            $reason = $e instanceof RequestException ? 'it answered '.$e->response->status() : 'no connection';
            throw new RuntimeException("Best Buy gave no products of $category: $reason");
        }
        if (! is_array($page['products'] ?? null)) {
            throw new RuntimeException("Unexpected answer of Best Buy for $category");
        }

        return $page;
    }
}
