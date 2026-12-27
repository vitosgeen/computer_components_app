{{-- $offers: null when eBay was not asked, the row then stays without a price --}}
@if ($offers)
    @php([$offer] = $offers)
    @if ($offer['similar'])
        Similar from
    @endif
    <strong @unless ($offer['similar']) data-cost="{{ $offer['price'] }}" data-shipping="{{ $offer['shipping'] }}" @endunless>${{ number_format($offer['price'], 2) }}</strong>
    @if ($offer['shipping'] !== 0.0)
        + {{ $offer['shipping'] ? '$' . number_format($offer['shipping'], 2) . ' ' : '' }}shipping
    @endif
    on eBay{{ in_array($offer['country'], ['US', ''], true) ? '' : ', from ' . Locale::getDisplayRegion('-' . $offer['country'], 'en') }}
@elseif ($offers !== null)
    Not found on eBay
@endif
