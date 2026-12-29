@extends(theme_path('frontend', 'layouts.base'))

@php($counted = (bool) config('services.google.analytics_id'))

@section('title', 'Privacy policy | BuildYourPC')

@push('head')
    <meta name="description" content="What BuildYourPC keeps about its visitors, why, for how long, and how to delete it.">
    <link rel="canonical" href="{{ route('privacy') }}">
@endpush

@section('content')
<main class="wrap article">
    <h1>Privacy policy</h1>
    <p>Last changed on 29 December 2026.</p>
    <p>BuildYourPC helps to choose PC parts that go together. You can use all of it without an account. We do not sell data about you or show ads.{{ $counted ? '' : ' We use no analytics.' }}</p>

    <h2>What we keep when you visit</h2>
    <ul>
        <li>A session, so that forms work and you stay signed in. It has your IP address, the name of your browser and the time of the last page. It ends after two hours without a visit and is deleted soon after.</li>
        <li>Cookies for that session. They are needed for the site to work; {{ $counted ? 'the only others are those of Google Analytics, described below' : 'there are none for ads or tracking' }}.</li>
        <li>Technical logs of the server: which pages were asked for, when and by which browser, and the IP address if something failed. New entries push out the old ones.</li>
        <li>Your choice of the light or dark theme. It stays in your browser.</li>
    </ul>

    @if ($counted)
        <h2 id="analytics">Google Analytics</h2>
        <p>We count visits with Google Analytics to see how many people come, from which sites, which pages they open and what they search for in the lists,
            and how often builds are finished, saved or shared and offers on eBay are opened. Google also learns your browser, your kind of device and your rough location.
            It uses the IP address for the location and does not keep it.</p>
        <p>It sets cookies whose names begin with “_ga”. They tell a new visitor from one who came back, and last up to six months.
            We do not use them for ads, and do not send Google your name, your email or the pages of private builds.</p>
        <p>If your browser's time zone is in the United States, you are counted until you turn it off here. Everyone else is asked first.
            Browsers that send the Global Privacy Control signal are not counted, unless you choose it here. Your answer stays in your browser.</p>
        <p data-analytics-state hidden><span role="status"></span> <button class="btn btn-outline-primary" type="button"></button></p>
    @endif

    <h2>What we keep when you save a build</h2>
    <p>The parts, the title, the comment and the date. A build is public unless you signed in and marked it private. We do not show who saved it, so please do not write personal details in the title or the comment.</p>

    <h2>What we keep when you sign in with Google</h2>
    <ul>
        <li>Your name, your email and the number of your Google account. We get them from Google; we never see your password and cannot open anything else in your Google account.</li>
        <li>A cookie that keeps you signed in on this browser until you sign out, for up to 400 days.</li>
    </ul>
    <p>We use this only to know which builds are yours and to show you your account. Other visitors do not see it, and we do not give it to anyone.</p>

    <h2>How to delete it</h2>
    <p>Sign in, open “My builds” and choose “Delete the account”. Your name, your email and all builds saved in that account are deleted at once. Copies in our backups are gone after about a month.</p>
    @if (config('app.contact_email'))
        <p>To delete a build that you saved without signing in, write to us.</p>
    @endif

    <h2>Other companies</h2>
    <p>Your browser loads some things straight from others, who then see your IP address: {{ $counted ? 'Google Analytics, if you are counted, ' : '' }}fonts from Bunny Fonts, styles and scripts from jsDelivr, and photos of some parts from their manufacturers. Signing in happens at Google, under the <a href="https://policies.google.com/privacy" rel="nofollow noopener">privacy policy of Google</a>. Offers link to eBay; we do not tell eBay who you are.</p>
    <p>The site and its data are on a rented server in the United States. Encrypted backups are kept in Google Drive too; Google cannot read them.</p>

    <h2>Changes and questions</h2>
    <p>If this policy changes, the new text and its date will be on this page.</p>
    @if (config('app.contact_email'))
        <p>Write to <a href="mailto:{{ config('app.contact_email') }}">{{ config('app.contact_email') }}</a> with any question about your data.</p>
    @endif
</main>
@endsection
