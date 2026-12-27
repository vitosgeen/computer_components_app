@extends(theme_path('frontend', 'layouts.base'))

@section('title', 'My builds | BuildYourPC')

@push('head')
    <meta name="robots" content="noindex">
    <link rel="stylesheet" href="{{ theme_asset('css/tile.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('css/part.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('css/builds.css') }}">
@endpush

@section('content')
@php($user = auth()->user())
<main class="wrap part-page">
    <h1>My builds</h1>
    @if ($builds->isEmpty())
        <p class="lead-text">You have not saved a build yet. <a href="{{ route('builder') }}">Put one together</a> and press “Save build”.</p>
    @else
        <p class="lead-text">Open one to change or delete it. Everyone can see those not marked “Private”.</p>
        @include(theme_path('frontend', 'partials.posts'))
        {{ $builds->onEachSide(1)->links('pagination::bootstrap-5') }}
    @endif
    <section class="account">
        <p class="lead-text">Signed in as {{ $user->name }}, {{ $user->email }}. Other visitors do not see it.</p>
        @if ($user->password === null)
            <details>
                <summary>Delete the account</summary>
                <form method="post" action="{{ route('account.destroy') }}">
                    @csrf
                    @method('delete')
                    <p>This deletes your name, your email and all builds you saved while signed in, public ones too. It cannot be undone.</p>
                    <button class="btn btn-outline-primary" type="submit">Delete the account and its builds</button>
                </form>
            </details>
        @else
            <p><a href="{{ route('profile.edit') }}">Change the password or delete the account</a></p>
        @endif
    </section>
</main>
@endsection
