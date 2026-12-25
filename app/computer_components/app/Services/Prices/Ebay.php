<?php

namespace App\Services\Prices;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/** Searches eBay's listings, https://developer.ebay.com/api-docs/buy/browse/overview.html */
class Ebay
{
    public const PER_PAGE = 200; // eBay gives no more at once

    /** @return list<array> new items that can be bought at once and are delivered to the USA, as eBay describes them */
    public function search(string $words, bool $fromUsa = true, int $page = 1): array
    {
        $token = $this->token();
        $this->countRequest();
        $context = 'contextualLocation='.rawurlencode('country=US,zip=10001'); // some zip is needed to know the shipping cost
        if ($campaign = config('shops.ebay.campaign')) {
            $context = "affiliateCampaignId=$campaign,$context"; // the links then bring a commission
        }

        return $this->answer(fn () => $this->http()->withToken($token)
            ->withHeaders(['X-EBAY-C-MARKETPLACE-ID' => 'EBAY_US', 'X-EBAY-C-ENDUSERCTX' => $context])
            ->get(config('shops.ebay.url').'/buy/browse/v1/item_summary/search', [
                'q' => $words,
                'filter' => 'conditionIds:{1000},buyingOptions:{FIXED_PRICE},deliveryCountry:US'.($fromUsa ? ',itemLocationCountry:US' : ''),
                'limit' => self::PER_PAGE,
                'offset' => ($page - 1) * self::PER_PAGE,
            ])->throw()->json())['itemSummaries'] ?? []; // there is no such field when nothing is found
    }

    private function token(): string
    {
        [$id, $secret] = [config('shops.ebay.client_id'), config('shops.ebay.client_secret')];
        if (! $id || ! $secret) {
            throw new RuntimeException('EBAY_CLIENT_ID or EBAY_CLIENT_SECRET is not set');
        }

        if ($token = Cache::get('ebay-token')) {
            return $token;
        }
        $answer = $this->answer(fn () => $this->http()->asForm()->withBasicAuth($id, $secret)
            ->post(config('shops.ebay.url').'/identity/v1/oauth2/token', [
                'grant_type' => 'client_credentials',
                'scope' => 'https://api.ebay.com/oauth/api_scope',
            ])->throw()->json());
        if (! is_string($answer['access_token'] ?? null) || ! is_int($answer['expires_in'] ?? null)) {
            throw new RuntimeException('Unexpected answer of eBay');
        }
        Cache::put('ebay-token', $answer['access_token'], $answer['expires_in'] - 300);

        return $answer['access_token'];
    }

    private function http(): PendingRequest
    {
        return Http::acceptJson()->connectTimeout(4)->timeout(10)
            ->retry(2, 300, fn (Throwable $e) => $e instanceof ConnectionException);
    }

    /** eBay allows a number of requests a day; what is above it would only be refused. */
    private function countRequest(): void
    {
        $day = self::day();
        Cache::add($day, 0, now()->addDays(2));
        if (Cache::increment($day) > config('shops.ebay.requests_a_day')) {
            throw new RuntimeException("Today's requests to eBay are used up");
        }
    }

    public function requestsToday(): int
    {
        return (int) Cache::get(self::day(), 0);
    }

    private static function day(): string
    {
        return 'ebay-requests-'.now()->toDateString();
    }

    private function answer(callable $request): array
    {
        try {
            $answer = $request();
        } catch (RequestException $e) {
            if ($e->response->status() === 401) {
                Cache::forget('ebay-token');
            }
            throw new RuntimeException('eBay answered '.$e->response->status().': '
                .($e->response->json('errors.0.message') ?? $e->response->json('error_description') ?? 'no reason given'));
        } catch (RuntimeException $e) {
            throw $e; // ours: no keys, or an answer without a token
        } catch (Throwable) {
            throw new RuntimeException('No connection to eBay');
        }

        return is_array($answer) ? $answer : throw new RuntimeException('Unexpected answer of eBay');
    }
}
