@extends(theme_path('frontend', 'layouts.base'))

@section('title', "$saved->title | BuildYourPC")

@if ($saved->is_private)
    @section('uncounted', 'yes')
@else
    @section('social-image', route('builds.card', ['build' => $saved->id, 'v' => $saved->updated_at->timestamp]))
@endif

@push('head')
    @if (config('shops.ebay.client_id'))
        <script src="{{ theme_asset('js/prices.js') }}" defer></script>
    @endif
    @if ($saved->is_private)
        <meta name="robots" content="noindex">
    @endif
    <meta name="description" content="PC build: {{ implode(', ', array_column($saved->parts, 'name')) }}.">
    <link rel="canonical" href="{{ $saved->url() }}">
    @include(theme_path('frontend', 'partials.breadcrumbs'), ['path' => [['Builds', route('builds.index')], [$saved->title, $saved->url()]]])
    <link rel="stylesheet" href="{{ theme_asset('css/tile.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('css/builder.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('css/part.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('css/builds.css') }}">
@endpush

@section('content')
<main class="wrap part-page post-page" data-prices>
    <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route($isOwn ? 'builds.mine' : 'builds.index') }}">{{ $isOwn ? 'My builds' : 'Builds' }}</a></nav>
    @if (session('saved'))
        <p class="post-saved" role="status" @if (session('saved') === 'new') data-new-build @endif>Your build is saved. {{ $saved->is_private ? 'Only you can see it.' : 'Everyone can see it at this address.' }}</p>
    @endif
    <h1>{{ $saved->title }}</h1>
    <p class="lead-text"><time datetime="{{ $saved->created_at->toDateString() }}">{{ $saved->created_at->format('j F Y') }}</time>
        @if ($saved->is_private)
            <span class="post-private">Private</span>
        @endif
    </p>
    @if ($saved->comment)
        <p class="post-comment">{{ $saved->comment }}</p>
    @endif
    @include(theme_path('frontend', 'partials.builder.summary'), ['parts' => $saved->parts])
    <div class="part-actions">
        <a class="btn btn-primary" href="{{ route('builder', $build->ids() + ['step' => 'summary']) }}">Open in the builder</a>
        @unless ($saved->is_private)
            @include(theme_path('frontend', 'partials.share'), ['url' => $saved->url(), 'title' => $saved->title])
        @endunless
        @if ($isOwn)
            <a class="btn btn-outline-primary" href="{{ route('builds.edit', $saved->id) }}">Edit text</a>
            <a class="btn btn-outline-primary" href="{{ route('builds.parts', $saved->id) }}">Change parts</a>
        @endif
        @if ($isOwn || auth()->user()?->can('admin'))
            <form method="post" action="{{ route('builds.destroy', $saved->id) }}" onsubmit="return confirm('Delete this build for good?')">
                @csrf
                @method('delete')
                <button class="btn btn-outline-primary" type="submit">Delete</button>
            </form>
        @endif
    </div>
</main>
@endsection
