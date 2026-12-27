@extends(theme_path('frontend', 'layouts.base'))

@section('title', 'PC builds from visitors' . ($builds->currentPage() > 1 ? ', page ' . $builds->currentPage() : '') . ' | BuildYourPC')

@push('head')
    <meta name="description" content="PC builds that visitors put together: processor, motherboard, memory, drive, graphics card, power supply and case that go together.">
    <link rel="canonical" href="{{ route('builds.index', $builds->currentPage() > 1 ? ['page' => $builds->currentPage()] : []) }}">
    <link rel="stylesheet" href="{{ theme_asset('css/tile.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('css/part.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('css/builds.css') }}">
@endpush

@section('content')
<main class="wrap part-page">
    <h1>Builds</h1>
    @if ($builds->isEmpty())
        <p class="lead-text">Nobody has saved a build yet. <a href="{{ route('builder') }}">Put yours together</a> and press “Save build”.</p>
    @else
        <p class="lead-text">Put together by visitors of the site. Open one to see its parts or to change it in the builder.</p>
        @include(theme_path('frontend', 'partials.posts'))
        {{ $builds->onEachSide(1)->links('pagination::bootstrap-5') }}
    @endif
</main>
@endsection
