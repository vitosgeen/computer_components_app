{{-- A small photo of the part $of over the default picture; $slot and $maker as in tile --}}
<span class="part-photo">
    @if (method_exists($of, 'thumbnail') && ($photo = $of->thumbnail()))
        <img src="{{ $photo }}" alt="" loading="lazy" onload="this.dataset.loaded = 1" onerror="this.remove()">
    @endif
    @include(theme_path('frontend', 'partials.builder.tile'))
</span>
