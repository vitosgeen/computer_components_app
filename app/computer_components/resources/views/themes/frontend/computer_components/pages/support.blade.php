@extends(theme_path('frontend', 'layouts.base'))

@section('title', 'Support | BuildYourPC')

@push('head')
    <meta name="description" content="Answers about the PC builder: how to save or share a build, and what to do when a part is not on the list or its compatibility is not confirmed.">
    <link rel="canonical" href="{{ route('support') }}">
@endpush

@section('content')
<main class="wrap article">
    <h1>Support</h1>

    <h2>How do I save or share a build?</h2>
    <p>Copy the address of the page. It holds the whole build, so anyone who opens it sees the same parts.</p>
    <p>When the build is complete and its parts go together, press “Save build” under it. It gets a page of its own in
        <a href="{{ route('builds.index') }}">Builds</a>, where everyone can see it.</p>
    @if (config('services.google.client_id'))
        <p>You need no account for that. If you <a href="{{ route('sign-in') }}">sign in with Google</a> first, you can later change or delete your builds, or keep them private.</p>
    @endif

    <h2>My part is not on the list. Will it work?</h2>
    <p>It may. Manufacturers test only some of the memory and drives on sale. If the type is right, for example DDR5 memory for a DDR5 board,
        it often works, but nobody has confirmed it.</p>

    <h2>Why does the builder say “Not confirmed”?</h2>
    <p>We have no such list for that motherboard. Check the manufacturer's page before you buy; the build page has a link to it.</p>

    <h2>I cannot find my motherboard</h2>
    <p>Try a part of its name, such as “B650 Tomahawk”, and clear the other filters. If a processor is chosen, only boards that list it are shown.
        Boards from some manufacturers are not in the builder yet.</p>

    <h2>Are the lists up to date?</h2>
    <p>They are copies of the manufacturers' lists and can be older than the originals. For a new processor or BIOS, check the manufacturer's page.</p>

    <p>New to this? Read <a href="{{ route('guides') }}">how to pick parts that go together</a>.</p>
</main>
@endsection
