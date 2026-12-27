@extends(theme_path('frontend', 'layouts.base'))

@php
    use App\Services\Builder\ChipFacts;
    use App\Services\Builder\PartSections;
@endphp

@section('title', 'GPU power supply and length chart by chip | BuildYourPC')

@push('head')
    <meta name="description" content="Recommended power supply, card length and power connectors for {{ $chips->flatten(1)->count() }} graphics chips{{ $chips->count() > 1 ? ' from ' . $chips->keys()->join(', ', ' and ') : '' }}, across {{ number_format($cards) }} cards, as their makers state.">
    <link rel="canonical" href="{{ route('guides.gpu') }}">
    @include(theme_path('frontend', 'partials.breadcrumbs'), ['path' => [['Guides', route('guides')], ['GPU power supply and length chart', route('guides.gpu')]]])
    <link rel="stylesheet" href="{{ theme_asset('css/builder.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('css/part.css') }}">
@endpush

@section('content')
<main class="wrap part-page">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('guides') }}">Guides</a></nav>
    <h1>GPU power supply and length chart</h1>
    <p class="lead-text">Cards with the same chip differ in length and in the power supply they need. The chart shows the least and the most
        across {{ number_format($cards) }} cards, as their makers state. The power supply is the one they recommend for the whole PC.</p>
    <p class="lead-text">Open a chip to see each card. For your case, compare the length with the longest graphics card that it takes:
        the <a href="{{ PartSections::url('case') }}">list of cases</a> has it.</p>

    @foreach ($chips as $brand => $rows)
        <h2 id="{{ Str::slug($brand) }}">{{ $brand }}</h2>
        <table class="parts chart chart-gpu" aria-labelledby="{{ Str::slug($brand) }}">
            <thead>
                <tr>
                    <th scope="col">Chip</th>
                    <th scope="col">Power supply</th>
                    <th scope="col">Card length</th>
                    <th scope="col">Power connectors</th>
                    <th scope="col">Cards</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as [$section, $facts])
                    <tr>
                        <th scope="row"><a href="{{ PartSections::url('gpu', $section) }}">{{ $section->name }}</a></th>
                        <td data-label="Power supply">{{ ChipFacts::range($facts->watts()->keys()->first(), $facts->watts()->keys()->last(), 'W') }}</td>
                        <td data-label="Length">{{ ChipFacts::range($facts->shortest()->length_mm, $facts->longest()->length_mm, 'mm') }}</td>
                        <td data-label="Connectors">{{ $facts->connectorNames() }}</td>
                        <td data-label="Cards">{{ $facts->count() }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach
</main>
@endsection
