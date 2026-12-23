{{-- The build drawn as a motherboard: each part sits in its own slot, the power supply and the case are below --}}
<aside class="pcb" aria-label="Your build" data-live-part="build">
    @foreach ($names as $slot => $name)
        @php
            $status = $build->status($slot);
            $title = $build->title($slot);
        @endphp
        <div @class(['slot', "slot-$slot", 'is-filled' => $title, 'is-current' => $step === $slot])>
            <a class="slot-link" href="{{ $link(['step' => $slot]) }}" @if ($step === $slot) aria-current="step" @endif>
                <span class="slot-name">@include(theme_path('frontend', 'partials.builder.icon')) {{ $name }}</span>
                <span class="slot-part">{{ $title ?? (in_array($slot, \App\Services\Builder\Build::OPTIONAL, true) ? 'Optional' : 'Empty') }}</span>
                @if ($status)
                    @include(theme_path('frontend', 'partials.builder.status'), ['short' => true, 'checks' => \App\Services\Builder\Fit::checks($build, $slot)])
                @endif
            </a>
            @if ($title)
                <a class="slot-remove" href="{{ $link([$slot => null, 'step' => $slot]) }}" aria-label="Remove {{ $title }}">&times;</a>
            @endif
        </div>
    @endforeach
    @if ($build->ids() && $step !== 'summary')
        <a class="pcb-summary" href="{{ $link(['step' => 'summary']) }}">View build</a>
    @endif
</aside>
