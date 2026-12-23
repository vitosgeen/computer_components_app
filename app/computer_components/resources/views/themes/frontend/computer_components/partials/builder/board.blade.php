{{-- The build drawn as a motherboard: each part sits in its own slot, the power supply and the case are below --}}
<div class="build-side" data-live-part="build">
<aside class="pcb" aria-label="Your build">
    @php
        $conflicts = $build->conflicts();
    @endphp
    @if ($conflicts)
        <div class="pcb-warning">
            <strong>These parts do not go together</strong>
            <ul>
                @foreach ($conflicts as $conflict)
                    <li>{{ $conflict['text'] }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @foreach ($names as $slot => $name)
        @php
            $status = $build->status($slot);
            $title = $build->title($slot);
        @endphp
        <div @class(['slot', "slot-$slot", 'is-filled' => $title, 'is-current' => $step === $slot,
            'is-conflict' => in_array($slot, array_merge(...array_column($conflicts, 'slots')), true)])>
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
@if ($build->canBeSaved())
    <a class="btn btn-outline-primary" href="{{ route('builds.create', $build->ids()) }}">Save build</a>
@endif
</div>
