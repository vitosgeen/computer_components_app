{{-- $offers: null when eBay could not be asked; $models: our parts that the similar ones are, by id --}}
@php
    use App\Services\Builder\PartPage;

    $similar = (bool) ($offers[0]['similar'] ?? false);
    $abroad = collect($offers)->contains(fn ($offer) => ! in_array($offer['country'], ['US', ''], true));
@endphp
@if ($similar)
    <p class="lead-text">Nobody sells exactly this part there now, as far as we can tell.</p>
    <h3>Similar models</h3>
    <p class="lead-text">{{ match (true) {
        $part instanceof App\Models\Motherboard => "Other $part->chipset boards of the same maker with $part->memory_type memory. The size, the slots and the tested parts may differ: look at the page of the model first.",
        $part instanceof App\Models\GraphicsCard => "Other $part->gpu cards of the same maker with $part->memory_gb GB. The size and the power connectors may differ: look at the page of the model first.",
        $part instanceof App\Models\PowerSupply => "Other $part->watts W power supplies of the same maker. The size and the connectors may differ: look at the page of the model first.",
        $part instanceof App\Models\Memory => ($specs = App\Services\Prices\MemorySpecs::of($part)) ? "Other $specs->type memory of the same maker with $specs->gb GB in a module at $specs->speed MT/s. The timings, the height and the number of modules may differ, and nobody has tested it on your board: check the part number on its maker's list first." : '',
        $part instanceof App\Models\PcCase => 'Cases of any maker that take motherboards of the same size and have about as much room inside. Compare the limits with your parts first.',
        default => "Other $part->radiator_mm mm coolers of the same maker. The sockets and the size may differ: look at the page of the model first.",
    } }}</p>
@endif
@if ($offers)
    <ul class="offers">
        @foreach ($offers as $offer)
            <li>
                <span>
                    <a href="{{ $offer['url'] }}" rel="nofollow noopener" target="_blank">{{ $offer['title'] }}</a>
                    @if (is_int($offer['similar']) && ($model = $models[$offer['similar']] ?? null))
                        <span class="offer-note">It is the <a href="{{ PartPage::url($model) }}">{{ PartPage::name($model) }}</a></span>
                        @if ($model instanceof App\Models\PcCase && ($limits = App\Services\Prices\SimilarCases::limits($model)))
                            <span class="offer-note">{{ $limits }}</span>
                        @endif
                    @endif
                </span>
                <span class="offer-price">
                    <strong>${{ number_format($offer['price'], 2) }}</strong>
                    <span>{{ match (true) { $offer['shipping'] === null => 'Shipping cost on eBay', $offer['shipping'] == 0 => 'Free shipping', default => '+ $' . number_format($offer['shipping'], 2) . ' shipping' } }}</span>
                    @if (! in_array($offer['country'], ['US', ''], true))
                        <span class="offer-note">Ships from {{ Locale::getDisplayRegion('-' . $offer['country'], 'en') }}</span>
                    @endif
                </span>
            </li>
        @endforeach
    </ul>
    <p class="lead-text">
        New, shipping counted to New York.
        @if ($abroad)
            What comes from abroad takes longer, and import duty may be added.
        @endif
        Prices are up to {{ config('shops.ebay.keep_hours') }} hours old: eBay shows the current one.
    </p>
@else
    <p class="lead-text">{{ $offers === null ? 'eBay does not answer now.' : 'We found no new one on eBay that is surely this part.' }}</p>
@endif
<p><a href="https://www.ebay.com/sch/i.html?_nkw={{ rawurlencode(preg_replace('/\s*\(rev\..*?\)|[™®]/iu', '', PartPage::name($part))) }}" rel="nofollow noopener" target="_blank">Search eBay yourself</a></p>
