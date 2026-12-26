@extends(theme_path('frontend', 'layouts.base'))

@section('title', 'How to pick parts | BuildYourPC')

@push('head')
    <meta name="description" content="How to choose a processor, motherboard, memory and drive that go together, step by step, and what the marks of the builder mean.">
    <link rel="canonical" href="{{ route('guides') }}">
@endpush

@section('content')
<main class="wrap article">
    <h1>How to pick parts that go together</h1>
    <p>Motherboard manufacturers test processors, memory and drives on each board and publish the lists.
        The builder follows those lists, so you do not have to compare them yourself.</p>

    <h2>Four steps</h2>
    <ol>
        <li><strong>Processor.</strong> It decides the socket, and with it the boards you can choose from.</li>
        <li><strong>Motherboard.</strong> You see only the boards whose manufacturer lists your processor. The “BIOS from” column
            is the first BIOS version that supports it. An older board from a shop may need an update first.</li>
        <li><strong>Memory.</strong> You see the modules tested on your board, and first of all those tested with your series of processors.</li>
        <li><strong>Storage.</strong> You see the drives tested on your board.</li>
    </ol>
    <p>You can start with any part you already have. If it is memory or a drive, the builder shows the motherboards it was tested on
        and then the processors they take.</p>

    <h2>What the marks mean</h2>
    <div class="marks">
        @foreach (['listed', 'other-cpu', 'unlisted', 'no-list', 'mismatch'] as $status)
            <div>@include(theme_path('frontend', 'partials.builder.status'))</div>
        @endforeach
    </div>

    <h2>Graphics card, power supply and case</h2>
    <p>The <a href="{{ route('guides.gpu') }}">GPU power supply and length chart</a> shows what the cards with each chip need.</p>

    <a class="btn btn-primary" href="{{ route('builder') }}">Start a build</a>
</main>
@endsection
