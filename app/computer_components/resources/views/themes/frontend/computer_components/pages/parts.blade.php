@extends(theme_path('frontend', 'layouts.base'))

@php
    use App\Services\Builder\PartSections;

    $number = $parts->currentPage() > 1 ? ', page ' . $parts->currentPage() : '';
    $kept = ['sort' => $sort ?: null];
    $tells = ['board' => 'supported processors, memory and drives', 'cooler' => 'sockets, size and noise', 'gpu' => 'size, power connectors and power supply',
        'psu' => 'connectors, length and efficiency', 'case' => 'what fits'][$step] ?? 'compatible motherboards';
    $title = match (true) {
        $facts !== null => "$section->name: " . ($facts->connectors()->isEmpty() ? 'power supply and card length' : 'power supply, card length and connectors'),
        $chipset !== null => "$section->name motherboards: supported {$chipset->topics()}",
        default => "$heading$number: $tells",
    };
    // the lists to go on to
    $more = match (true) {
        $section === null => ['socket' => 'By socket', 'chipset' => 'By chipset', 'maker' => 'By manufacturer', 'type' => 'By type',
            'brand' => 'By chip maker', 'chip' => 'By chip',
            'watts' => 'By power', 'efficiency' => 'By efficiency', 'fits' => 'By motherboard', 'radiator' => 'By radiator'],
        $step === 'board' && $section->filter === 'socket' => ['chipset' => "Chipsets for $section->name"],
        $step === 'gpu' && $section->filter === 'brand' => ['chip' => "$section->name chips"],
        default => [],
    };
@endphp

@section('title', "$title | BuildYourPC")

@push('head')
    @if (config('shops.ebay.client_id'))
        <script src="{{ theme_asset('js/prices.js') }}" defer></script>
    @endif
    <meta name="description" content="{{ ($facts ?? $chipset)?->summary() ?? $about }}">
    @if ($indexed)
        <link rel="canonical" href="{{ PartSections::url($step, $section, $number ? ['page' => $parts->currentPage()] : []) }}">
        @if ($section)
            @include(theme_path('frontend', 'partials.breadcrumbs'), ['path' => [[$kind, PartSections::url($step)], [$section->name, PartSections::url($step, $section)]]])
        @endif
    @else
        <meta name="robots" content="noindex, follow">
    @endif
    <link rel="stylesheet" href="{{ theme_asset('css/tile.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('css/builder.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('css/part.css') }}">
@endpush

@section('content')
<div data-live>
    <main class="wrap part-page" data-live-part="list">
        @if ($section)
            <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ PartSections::url($step) }}">{{ $kind }}</a></nav>
        @endif
        <h1>{{ $heading }}</h1>
        <p class="lead-text">{{ $about }}
            @if ($twin)
                <a href="{{ PartSections::url($twin[0], $twin[1]) }}">{{ $twin[1]->name }} {{ $twin[0] === 'cpu' ? 'processors' : 'motherboards' }}</a>
            @endif
            @if ($step === 'gpu' && (! $section || $facts))
                <a href="{{ route('guides.gpu') }}">Compare power supply and length by chip</a>
            @endif
        </p>

        @if ($facts)
            @include(theme_path('frontend', 'partials.chip'), ['sections' => $supplies])
            <h2>All {{ $heading }}</h2>
        @elseif ($chipset)
            @include(theme_path('frontend', 'partials.chipset'), ['facts' => $chipset, 'sections' => $forBoards['cpu'], 'memory' => $forBoards['memory']])
            <h2>All {{ $heading }}</h2>
        @endif

        @include(theme_path('frontend', 'partials.builder.filters'))
        @include(theme_path('frontend', 'partials.builder.parts'))

        @foreach ($more as $filter => $title)
            @php($links = $sections->where('filter', $filter)->when($section, fn ($links) => $links->filter(fn ($link) => $options[$filter]->contains(fn ($text, $value) => PartSections::same($link, [$filter => $value])))))
            @php($links = match ($filter) { 'chip' => $links->sortByDesc('name', SORT_NATURAL), 'watts', 'radiator' => $links->sortBy('name', SORT_NATURAL), default => $links })
            @if ($links->isNotEmpty())
                <h2>{{ $title }}</h2>
                <ul class="chips">
                    @foreach ($links as $link)
                        <li><a href="{{ PartSections::url($step, $link) }}">{{ $link->name }}</a></li>
                    @endforeach
                </ul>
            @endif
        @endforeach
    </main>
    <div class="visually-hidden" role="status" data-live-news></div>
</div>
@endsection
