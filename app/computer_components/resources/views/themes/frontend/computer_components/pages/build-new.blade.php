@extends(theme_path('frontend', 'layouts.base'))

@section('title', 'Save your build | BuildYourPC')

@push('head')
    <meta name="robots" content="noindex">
    <link rel="stylesheet" href="{{ theme_asset('css/part.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('css/builds.css') }}">
@endpush

@section('content')
<main class="wrap part-page">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('builder', $build->ids() + ['step' => 'summary']) }}">Your build</a></nav>
    <h1>Save your build</h1>
    <p class="lead-text">
        @if ($changing)
            You are changing “{{ $changing->title }}”.
        @elseif (auth()->check())
            It gets a page of its own in <a href="{{ route('builds.index') }}">Builds</a>. You can change, hide or delete it later in <a href="{{ route('builds.mine') }}">My builds</a>.
        @else
            It gets a page of its own in <a href="{{ route('builds.index') }}">Builds</a>, and everyone can see it. You cannot change or delete it later.
            @if (config('services.google.client_id'))
                To be able to, or to keep it private, <a href="{{ route('sign-in', ['to' => route('builds.create', $build->ids(), false)]) }}">sign in first</a>.
            @endif
        @endif
    </p>
    <div class="post-new">
        <form method="post" action="{{ route('builds.store') }}">
            @csrf
            @foreach ($build->ids() as $slot => $id)
                <input type="hidden" name="{{ $slot }}" value="{{ $id }}">
            @endforeach
            <label class="post-trap" aria-hidden="true">Website <input name="website" tabindex="-1" autocomplete="off"></label>
            @include(theme_path('frontend', 'partials.build-text'), ['of' => $changing])
            <div class="part-actions">
                @if ($changing)
                    <button class="btn btn-primary" type="submit" name="replace" value="{{ $changing->id }}">Save changes</button>
                    <button class="btn btn-outline-primary" type="submit">Save as a new build</button>
                @else
                    <button class="btn btn-primary" type="submit">Save build</button>
                @endif
            </div>
        </form>
        <dl class="specs">
            @foreach ($build->ids() as $slot => $id)
                <div><dt>{{ $names[$slot] }}</dt><dd>{{ $build->title($slot) }}</dd></div>
            @endforeach
        </dl>
    </div>
</main>
@endsection
