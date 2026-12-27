@extends(theme_path('frontend', 'layouts.base'))

@section('title', 'About: where the data comes from | BuildYourPC')

@push('head')
    <meta name="description" content="What BuildYourPC is, where its lists of compatible PC parts come from, how fresh they are and what it does not know.">
    <link rel="canonical" href="{{ route('about') }}">
    @include(theme_path('frontend', 'partials.structured'), ['data' => ['@type' => 'AboutPage', 'name' => 'About BuildYourPC', 'url' => route('about'),
        'about' => ['@id' => route('home') . '#organization']]])
@endpush

@section('content')
<main class="wrap article">
    <h1>About BuildYourPC</h1>
    <p>BuildYourPC helps you choose PC parts that go together. It is free and needs no account. It is an independent site:
        it does not belong to a manufacturer or a shop, and it sells nothing itself.</p>

    <h2>Where the data comes from</h2>
    <p>From the manufacturers themselves:</p>
    <ul>
        <li><strong>Processors, memory and drives:</strong> the support lists that motherboard manufacturers publish for each board, with the BIOS version that a processor needs.</li>
        <li><strong>Graphics cards, power supplies, cases and coolers:</strong> the sizes, connectors, sockets and power on the manufacturers' product pages.</li>
    </ul>
    <p>The site now has {{ $counts }}. Motherboards are from {{ $makers }}.</p>

    <h2>How the builder decides</h2>
    <p>“Tested” means that the board's manufacturer lists the part. For the rest, the builder compares sizes, sockets and power.
        When we do not have a number or a list, it says so instead of guessing. The <a href="{{ route('guides') }}">guide</a> explains each mark.</p>

    <h2>How fresh it is</h2>
    <p>Our copy of the data is from <time datetime="{{ $updated->toDateString() }}">{{ $updated->format('j F Y') }}</time>.
        The original lists may have changed since then, so check the manufacturer's page before you buy.</p>

    @if (config('shops.ebay.client_id'))
        <h2>Prices</h2>
        <p>Prices are those of new items on eBay that we recognise as the same part. We ask eBay when you open a page and keep the answer for up to {{ config('shops.ebay.keep_hours') }} hours.
            @if (config('shops.ebay.campaign'))
                eBay may pay us a commission when you buy after following a link. It does not change the price or the order of the offers.
            @endif
        </p>
    @endif

    <h2>Found a mistake?</h2>
    <p>
        @if (config('app.contact_email'))
            Write to <a href="mailto:{{ config('app.contact_email') }}">{{ config('app.contact_email') }}</a> with the address of the page and what is wrong.
        @else
            Follow the manufacturer's page: it is the source, and it is right.
        @endif
    </p>
</main>
@endsection
