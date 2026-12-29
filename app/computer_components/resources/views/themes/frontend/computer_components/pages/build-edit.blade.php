@extends(theme_path('frontend', 'layouts.base'))

@section('title', 'Edit your build | BuildYourPC')

@if ($saved->is_private)
    @section('uncounted', 'yes')
@endif

@push('head')
    <meta name="robots" content="noindex">
    <link rel="stylesheet" href="{{ theme_asset('css/part.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('css/builds.css') }}">
@endpush

@section('content')
<main class="wrap part-page">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('builds.mine') }}">My builds</a> / <a href="{{ $saved->url() }}">{{ $saved->title }}</a></nav>
    <h1>Edit your build</h1>
    <p class="lead-text">To choose other parts, <a href="{{ route('builds.parts', $saved->id) }}">open it in the builder</a>.</p>
    <div class="post-new">
        <form method="post" action="{{ route('builds.update', $saved->id) }}">
            @csrf
            @method('patch')
            @include(theme_path('frontend', 'partials.build-text'), ['of' => $saved, 'title' => ''])
            <button class="btn btn-primary" type="submit">Save changes</button>
        </form>
    </div>
</main>
@endsection
