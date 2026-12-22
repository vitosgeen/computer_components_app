@extends(theme_path('frontend', 'layouts.base'))

@section('title', 'Page not found | BuildYourPC')

@section('content')
<main class="wrap article">
    <h1>Page not found</h1>
    <p>There is no page at this address. It may have moved, or the link has a mistake.</p>
    <a class="btn btn-primary" href="{{ route('builder') }}">Start a build</a>
    <a class="btn btn-outline-primary" href="{{ route('home') }}">Go to the home page</a>
</main>
@endsection
