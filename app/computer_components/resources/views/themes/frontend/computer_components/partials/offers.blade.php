{{-- $offers: null when eBay could not be asked --}}
@if ($offers)
    <ul class="offers">
        @foreach ($offers as $offer)
            <li>
                <a href="{{ $offer['url'] }}" rel="nofollow noopener" target="_blank">{{ $offer['title'] }}</a>
                <span class="offer-price">
                    <strong>${{ number_format($offer['price'], 2) }}</strong>
                    <span>{{ match (true) { $offer['shipping'] === null => 'Shipping cost on eBay', $offer['shipping'] == 0 => 'Free shipping', default => '+ $' . number_format($offer['shipping'], 2) . ' shipping' } }}</span>
                </span>
            </li>
        @endforeach
    </ul>
    <p class="lead-text">New, sold in the USA, shipping counted to New York. Prices are up to {{ config('shops.ebay.keep_hours') }} hours old: eBay shows the current one.</p>
@else
    <p class="lead-text">{{ $offers === null ? 'eBay does not answer now.' : 'We found no new one on eBay that is surely this part.' }}</p>
@endif
<p><a href="https://www.ebay.com/sch/i.html?_nkw={{ rawurlencode(preg_replace('/\s*\(rev\..*?\)|[™®]/iu', '', App\Services\Builder\PartPage::name($part))) }}" rel="nofollow noopener" target="_blank">Search eBay yourself</a></p>
