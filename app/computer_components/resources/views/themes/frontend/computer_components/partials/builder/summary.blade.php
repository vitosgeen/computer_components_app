{{-- The parts of $build in words. A saved build gives its $parts too: only those are shown, by name if the part is gone --}}
@php($details = [
    'cpu' => $build->cpu ? [$build->cpu->socket, $build->cpu->cores ? $build->cpu->cores . ' cores' : null, $build->cpu->frequency, $build->cpu->tdp] : [],
    'board' => $build->board ? [$build->board->socket, $build->board->chipset, $build->board->form_factor, $build->board->memory_type] : [],
    'memory' => $build->memory ? [$build->memory->part_number, $build->memory->type, $build->memory->speed] : [],
    'storage' => $build->storage ? [$build->storage->type, $build->storage->interface, $build->storage->size] : [],
    'cooler' => $build->cooler ? [ucfirst((string) $build->cooler->cooler_type), \App\Services\Builder\PartPage::coolerSize($build->cooler)] : [],
    'gpu' => $build->gpu ? [$build->gpu->gpu, $build->gpu->memory_gb ? (float) $build->gpu->memory_gb . ' GB' : null] : [],
    'psu' => $build->psu ? [$build->psu->watts . ' W', $build->psu->efficiency ? '80 PLUS ' . $build->psu->efficiency : null, $build->psu->form_factor] : [],
    'case' => $build->case ? [$build->case->case_type] : [],
])
{{-- prices.js writes the total here; not when a part of a saved build is gone, as it would be too low --}}
@if (config('shops.ebay.client_id') && $build->ids() && ! array_diff_key($parts ?? [], $build->ids()))
    <p class="summary-total" role="status" data-total></p>
@endif
<dl class="summary">
    @foreach (($parts ?? null) ? array_intersect_key($names, $parts) : $names as $slot => $name)
        <div class="summary-row">
            <dt>
                @if ($build->$slot)
                    @include(theme_path('frontend', 'partials.builder.tile'), ['maker' => $build->maker($slot)])
                @endif
                {{ $name }}
            </dt>
            <dd>
                @if ($build->$slot)
                    <a class="part-title" id="part-{{ $slot }}" href="{{ \App\Services\Builder\PartPage::url($build->$slot, $build->ids()) }}">{{ $build->title($slot) }}</a>
                    <span class="summary-details">{{ implode(', ', array_filter($details[$slot])) }}</span>
                    @if (config('shops.ebay.client_id'))
                        <span class="part-price"><a hidden aria-describedby="part-{{ $slot }}" data-price="{{ route('part.price', ['kind' => array_search($slot, \App\Services\Builder\PartPage::KINDS, true), 'part' => $build->$slot->id]) }}" href="{{ \App\Services\Builder\PartPage::url($build->$slot, $build->ids()) }}#offers"></a></span>
                    @endif
                    @if ($status = $build->status($slot))
                        <span>@include(theme_path('frontend', 'partials.builder.status'), ['short' => false, 'checks' => \App\Services\Builder\Fit::checks($build, $slot)])</span>
                    @endif
                    @if ($slot === 'case' && $status && ! $build->case->isOpen())
                        <span class="status-note">Some limits of a case may hold only without its drive cage.</span>
                    @endif
                    @if ($build->$slot->link)
                        <a href="{{ $build->$slot->link }}" rel="noopener noreferrer" target="_blank">Manufacturer's page</a>
                    @endif
                @elseif ($parts ?? null)
                    <span class="part-title">{{ $parts[$slot]['name'] }}</span>
                    <span class="summary-details">It is no longer on the site.</span>
                @else
                    <a href="{{ $link(['step' => $slot]) }}">Choose {{ $slot === 'storage' ? 'a drive' : ($slot === 'memory' ? 'memory' : 'a ' . strtolower($name)) }}</a>
                    @if (in_array($slot, \App\Services\Builder\Build::OPTIONAL, true))
                        <span class="summary-details">Optional</span>
                    @endif
                @endif
            </dd>
        </div>
    @endforeach
</dl>
