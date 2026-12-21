{{-- Default picture of a part: its kind ($slot, may be null) with the mark of its manufacturer ($maker) --}}
<span class="tile" style="--maker: {{ \App\Services\Builder\MakerBadge::colour($maker) }}" aria-hidden="true">
    @isset($slot)
        @include(theme_path('frontend', 'partials.builder.icon'))
    @endisset
    <span class="tile-maker">{{ \App\Services\Builder\MakerBadge::label($maker) }}</span>
</span>
