@extends(theme_path('frontend', 'layouts.base'))

@php
    use App\Services\Builder\Build;
    use App\Services\Builder\Fit;

    $headings = ['cpu' => 'Choose a processor', 'board' => 'Choose a motherboard', 'memory' => 'Choose memory',
        'storage' => 'Choose a drive', 'cooler' => 'Choose a cooler', 'gpu' => 'Choose a graphics card', 'psu' => 'Choose a power supply', 'case' => 'Choose a case',
        'summary' => $build->conflicts() ? 'Some parts do not go together' : ($build->isComplete() ? 'Your build is ready' : 'Your build so far')];
    // the chosen parts that limit the choice of an optional one
    $limits = collect(Fit::limiting($build, $step))->map(fn (string $slot) => $build->title($slot))->filter()->join(', ', ' and ');
    $plural = ['cooler' => 'coolers', 'gpu' => 'graphics cards', 'psu' => 'power supplies', 'case' => 'cases'][$step] ?? '';
    $sort ??= '';
    // links from other sites may add marks of their own, such as utm_source or fbclid
    $isStart = preg_grep('/^(utm_\w+|\w*clid)$/', array_keys(request()->query()), PREG_GREP_INVERT) === [];
    // what the links that change the table keep
    $kept = ['step' => $step, 'all' => $showAll ? 1 : null, 'sort' => $sort ?: null];
@endphp

@section('title', ($isStart ? 'PC builder: choose parts that go together' : $headings[$step]) . ' | BuildYourPC')

{{-- the link holds the build, so people send it to each other --}}
@if ($build->ids())
    @section('social-title', 'PC build: ' . collect($build->ids())->only(['cpu', 'gpu'])->whenEmpty(fn () => collect($build->ids())->take(2))->keys()->map($build->title(...))->join(' and '))
    @section('social-text', collect($build->ids())->keys()->map($build->title(...))->join(', ') . '.')
@endif

@push('head')
    @if (config('shops.ebay.client_id'))
        <script src="{{ theme_asset('js/prices.js') }}" defer></script>
    @endif
    @if (! $isStart)
        <meta name="robots" content="noindex, follow">
    @else
        <meta name="description" content="Start a PC build with a processor, motherboard, memory or drive that you have. At each step you see the parts that go together with those you chose.">
        <link rel="canonical" href="{{ route('builder') }}">
    @endif
    <link rel="stylesheet" href="{{ theme_asset('css/tile.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('css/builder.css') }}">
@endpush

@section('content')
<div class="builder" data-live>
    @include(theme_path('frontend', 'partials.builder.board'))

    <main class="builder-main" data-live-part="parts">
        <h1>{{ $headings[$step] }}</h1>

        @if ($step === 'summary')
            <p class="lead-text" @if ($build->canBeSaved()) data-ready="{{ implode('-', $build->ids()) }}" @endif>The address of this page holds the whole build. Copy it to share the build{{ $build->canBeSaved() ? ', or save it to publish it in Builds' : '' }}.</p>
            @include(theme_path('frontend', 'partials.builder.summary'), ['parts' => null])
            <div class="part-actions">
                @if ($build->ids())
                    @include(theme_path('frontend', 'partials.share'), ['url' => route('builder', $build->ids()), 'title' => 'PC build'])
                @endif
                <a class="btn btn-outline-primary" href="{{ route('builder') }}">Start a new build</a>
            </div>
        @else
            <p class="lead-text">
                @if ($step === 'cpu')
                    @if ($build->board)
                        {{ $build->hasCpuList() ? 'Processors ' . $build->board->manufacturer->name . ' lists for the ' . $build->board->title . '.' : '' }}
                    @elseif ($others = $build->partNames('cpu'))
                        Processors for the motherboards that list the {{ $others }}.
                    @else
                        @if ($build->cooler)
                            Processors for sockets that the {{ $build->title('cooler') }} does not fit are left out.
                        @endif
                        Next you will see only the motherboards whose manufacturer lists this processor.
                        Already have another part? Start with the <a href="{{ $link(['step' => 'board']) }}">motherboard</a>,
                        <a href="{{ $link(['step' => 'memory']) }}">memory</a> or <a href="{{ $link(['step' => 'storage']) }}">drive</a>.
                    @endif
                @elseif ($step === 'board')
                    {{ $build->partNames() ? ($showAll ? 'Motherboards that may take the ' : 'Motherboards whose manufacturer lists the ') . $build->partNames() . '.'
                        : 'Or start with the processor, memory or drive you have to see only the boards that take it.' }}
                    {{ $build->case ? 'Boards too large for the ' . $build->title('case') . ' are left out, the largest that fit come first.' : '' }}
                    {{ $build->cooler && ! $build->cpu ? 'Boards with a socket that the ' . $build->title('cooler') . ' does not fit are left out.' : '' }}
                @elseif ($limits)
                    {{ $showAll ? 'All ' . $plural . ', also those that do not go' : ucfirst($plural) . ' that go' }} with the {{ $limits }}.
                @elseif ($step === 'cooler')
                    Optional: some processors come with a cooler in the box.
                    <a href="{{ $link(['step' => 'cpu']) }}">Choose a processor</a> first to see only the coolers for its socket.
                @elseif ($step === 'gpu')
                    Optional: many processors have graphics of their own.
                @elseif ($step === 'psu')
                    <a href="{{ $link(['step' => 'gpu']) }}">Choose a graphics card</a> first to see which of them are strong enough for it.
                @elseif ($step === 'case')
                    Choose the other parts first to see only the cases that take them.
                @elseif (! $build->board)
                    {{ $step === 'memory' ? 'Modules' : 'Drives' }} tested by motherboard manufacturers{{ ($others = $build->partNames($step)) ? " on the boards that list the $others" : '' }}.
                    Next you will see only the boards they were tested on.
                    {{ $step === 'memory' ? 'The part number is on the label of the module.' : 'The model is on the label of the drive.' }}
                @elseif ($step === 'memory' && $build->hasMemoryList())
                    Modules {{ $build->board->manufacturer->name }} tested on the {{ $build->board->title }}{{ $otherCpu && ! $allOtherCpu && ! $showAll ? ' with processors like the ' . $build->cpu->name : '' }}.
                @elseif ($step === 'storage' && $build->hasStorageList())
                    Drives {{ $build->board->manufacturer->name }} tested on the {{ $build->board->title }}. Others may work too.
                @endif
            </p>
            @if ($plural && $build->$step === null)
                <p><a href="{{ $link(['step' => $build->optionalAfter($step)]) }}">Continue without a {{ strtolower($names[$step]) }}</a></p>
            @endif
            @if ($misfits)
                <p>
                    @if ($showAll)
                        <a href="{{ $link(['all' => null] + $kept + $filters) }}">Show only {{ $plural }} that fit</a>
                    @else
                        <a href="{{ $link(['all' => 1] + $kept + $filters) }}">Show also {{ number_format($misfits) }} that {{ $misfits === 1 ? 'does' : 'do' }} not fit or {{ $misfits === 1 ? 'is' : 'are' }} not confirmed</a>
                    @endif
                </p>
            @endif
            @if ($otherBoards)
                @php($own = $build->memory && $build->storage ? 'both parts' : ($build->memory ? 'this memory' : 'this drive'))
                <p>
                    @if ($showAll)
                        <a href="{{ $link(['all' => null] + $kept + $filters) }}">Show only boards tested with {{ $own }}</a>
                    @else
                        <a href="{{ $link(['all' => 1] + $kept + $filters) }}">Show also {{ number_format($otherBoards) }} {{ Str::plural('board', $otherBoards) }} that may take {{ $build->memory && $build->storage ? 'them' : 'it' }}, but {{ $otherBoards === 1 ? 'was' : 'were' }} not tested with {{ $own }}</a>
                    @endif
                </p>
            @endif
            @if ($allOtherCpu)
                <p class="notice">{{ $build->board->manufacturer->name }} tested memory on this board only with processors of other series
                    than the {{ $build->cpu->name }}. These modules may still work with it.</p>
            @elseif ($otherCpu)
                <p>
                    @if ($showAll)
                        <a href="{{ $link(['all' => null] + $kept + $filters) }}">Show only memory tested with processors like the {{ $build->cpu->name }}</a>
                    @else
                        <a href="{{ $link(['all' => 1] + $kept + $filters) }}">Show also {{ number_format($otherCpu) }} tested only with other processors</a>
                    @endif
                </p>
            @endif
            @if ($step === 'cpu' && $build->board && ! $build->hasCpuList())
                <p class="notice">We have no processor list from {{ $build->board->manufacturer->name }} for the {{ $build->board->title }}.
                    These processors are listed for other {{ \App\Services\Builder\PartsCatalog::chipsetHasCpus($build->board) ? $build->board->chipset : $build->board->socket }} boards, not confirmed for this one.
                    Check the board's page first.</p>
            @elseif ($step === 'memory' && $build->board && ! $build->hasMemoryList())
                <p class="notice">We have no memory list from {{ $build->board->manufacturer->name }} for the {{ $build->board->title }}.
                    @if ($build->memoryTypes())
                        These are {{ implode(' and ', $build->memoryTypes()) }} modules tested on other boards, not confirmed for this one.
                        Check that the board takes full-size modules, not SO-DIMM.
                    @else
                        Its memory type is not known either, so there is nothing to suggest.
                    @endif
                </p>
            @elseif ($step === 'storage' && $build->board && ! $build->hasStorageList())
                <p class="notice">We have no drive list from {{ $build->board->manufacturer->name }} for the {{ $build->board->title }}.
                    These are SATA drives tested on other boards. For an M.2 drive, check the board's page first.</p>
            @endif

            @include(theme_path('frontend', 'partials.builder.filters'))
            @include(theme_path('frontend', 'partials.builder.parts'))
        @endif
    </main>
    <div class="visually-hidden" role="status" data-live-news></div>
</div>
@endsection
