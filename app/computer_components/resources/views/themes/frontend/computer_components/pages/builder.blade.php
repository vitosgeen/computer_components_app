@extends(theme_path('frontend', 'layouts.base'))

@php
    use App\Services\Builder\Build;

    $names = ['cpu' => 'Processor', 'board' => 'Motherboard', 'memory' => 'Memory', 'storage' => 'Storage'];
    $headings = ['cpu' => 'Choose a processor', 'board' => 'Choose a motherboard', 'memory' => 'Choose memory',
        'storage' => 'Choose a drive', 'summary' => $build->isComplete() ? 'Your build is ready' : 'Your build so far'];
    // columns of the parts table after the name: a name from PartsCatalog::SORTS => heading
    $columns = [
        'cpu' => ['socket' => 'Socket', 'cores' => 'Cores', 'clock' => 'Base clock', 'power' => 'Power', 'boards' => 'Boards'],
        'board' => ['socket' => 'Socket', 'chipset' => 'Chipset', 'form' => 'Size', 'ram' => 'Memory', 'bios' => 'BIOS from'],
        'memory' => ['size' => 'Size', 'type' => 'Type', 'speed' => 'Speed', 'timing' => 'Timings'],
        'storage' => ['type' => 'Type', 'interface' => 'Interface', 'size' => 'Capacity'],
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
        @elseif ($needsBoard)
            <p class="lead-text">Manufacturers test {{ $step === 'memory' ? 'memory' : 'drives' }} on each motherboard separately,
                so choose the motherboard first.</p>
            <a class="btn btn-primary" href="{{ $link(['step' => 'board']) }}">Choose a motherboard</a>
        @else
            <p class="lead-text">
                @switch($step)
                    @case('cpu')
                        {{ $build->board && $build->hasCpuList() ? 'Processors ' . $build->board->manufacturer->name . ' lists for the ' . $build->board->title . '.'
                            : ($build->board ? '' : 'Next you will see only the motherboards whose manufacturer lists this processor.') }}
                        @break
                    @case('board')
                        {{ $build->cpu ? 'Motherboards whose manufacturer lists the ' . $build->cpu->name . '.'
                            : 'Or start with the processor to see only the boards that take it.' }}
                        @break
                    @case('memory')
                        @if ($build->hasMemoryList())
                            Modules {{ $build->board->manufacturer->name }} tested on the {{ $build->board->title }}{{ $otherCpu && ! $allOtherCpu && ! $showAll ? ' with processors like the ' . $build->cpu->name : '' }}.
                        @endif
                        @break
                    @case('storage')
                        @if ($build->hasStorageList())
                            Drives {{ $build->board->manufacturer->name }} tested on the {{ $build->board->title }}. Others may work too.
                        @endif
                        @break
                @endswitch
            </p>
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
            @elseif ($step === 'memory' && ! $build->hasMemoryList())
                <p class="notice">We have no memory list from {{ $build->board->manufacturer->name }} for the {{ $build->board->title }}.
                    @if ($build->memoryTypes())
                        These are {{ implode(' and ', $build->memoryTypes()) }} modules tested on other boards, not confirmed for this one.
                        Check that the board takes full-size modules, not SO-DIMM.
                    @else
                        Its memory type is not known either, so there is nothing to suggest.
                    @endif
                </p>
            @elseif ($step === 'storage' && ! $build->hasStorageList())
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
