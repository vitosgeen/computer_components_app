@extends(theme_path('frontend', 'layouts.base'))

@php
    use App\Services\Builder\Build;

    $names = ['cpu' => 'Processor', 'board' => 'Motherboard', 'memory' => 'Memory', 'storage' => 'Storage'];
    $headings = ['cpu' => 'Choose a processor', 'board' => 'Choose a motherboard', 'memory' => 'Choose memory',
        'storage' => 'Choose a drive', 'summary' => $build->isComplete() ? 'Your build is ready' : 'Your build so far'];
    // columns of the parts table after the name: a name from PartsCatalog::SORTS => heading
    $columns = [
        'cpu' => ['socket' => 'Socket', 'cores' => 'Cores', 'clock' => 'Base clock', 'power' => 'Power', 'boards' => 'Boards'],
        'board' => ['socket' => 'Socket', 'chipset' => 'Chipset', 'form' => 'Size', 'ram' => 'Memory'] + ($build->cpu ? ['bios' => 'BIOS from'] : []),
        'memory' => ['size' => 'Size', 'type' => 'Type', 'speed' => 'Speed', 'timing' => 'Timings'] + ($build->startsWith('memory') ? ['boards' => 'Boards'] : []),
        'storage' => ['type' => 'Type', 'interface' => 'Interface', 'size' => 'Capacity'] + ($build->startsWith('storage') ? ['boards' => 'Boards'] : []),
    ][$step] ?? [];
    $sort ??= '';
    // what the links that change the table keep
    $kept = ['step' => $step, 'all' => $showAll ? 1 : null, 'sort' => $sort ?: null];
@endphp

@section('title', $headings[$step] . ' | BuildYourPC')

@push('head')
    <link rel="stylesheet" href="{{ theme_asset('css/tile.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('css/builder.css') }}">
@endpush

@section('content')
<div class="builder">
    @include(theme_path('frontend', 'partials.builder.board'))

    <main class="builder-main">
        <h1>{{ $headings[$step] }}</h1>

        @if ($step === 'summary')
            @include(theme_path('frontend', 'partials.builder.summary'))
        @else
            <p class="lead-text">
                @if ($step === 'cpu')
                    @if ($build->board)
                        {{ $build->hasCpuList() ? 'Processors ' . $build->board->manufacturer->name . ' lists for the ' . $build->board->title . '.' : '' }}
                    @elseif ($others = $build->partNames('cpu'))
                        Processors for the motherboards that list the {{ $others }}.
                    @else
                        Next you will see only the motherboards whose manufacturer lists this processor.
                        Already have another part? Start with the <a href="{{ $link(['step' => 'board']) }}">motherboard</a>,
                        <a href="{{ $link(['step' => 'memory']) }}">memory</a> or <a href="{{ $link(['step' => 'storage']) }}">drive</a>.
                    @endif
                @elseif ($step === 'board')
                    {{ $build->partNames() ? ($showAll ? 'Motherboards that may take the ' : 'Motherboards whose manufacturer lists the ') . $build->partNames() . '.'
                        : 'Or start with the processor, memory or drive you have to see only the boards that take it.' }}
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
</div>
<div class="visually-hidden" role="status" data-builder-news></div>
@endsection
