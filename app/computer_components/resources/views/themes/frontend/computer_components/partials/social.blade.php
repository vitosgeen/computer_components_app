{{--
    What social networks and messengers show with a link. The title, the description and the address are those that the page
    gives to search engines, taken from its head ($head) so that they are written once. A page may set the sections
    "social-title", "social-text" and "social-image" (an address).
--}}
@php
    $of = fn (string $pattern) => preg_match($pattern, $head, $found) ? $found[1] : null; // escaped already
    $title = trim($__env->yieldContent('social-title')) ?: trim(Str::beforeLast($__env->yieldContent('title', 'BuildYourPC'), ' | BuildYourPC'));
    $text = trim($__env->yieldContent('social-text')) ?: $of('/<meta name="description" content="([^"]*)"/')
        ?? 'Choose PC parts and see at once whether they go together, by the lists and sizes of their manufacturers.';
    $image = trim($__env->yieldContent('social-image'));
@endphp
<meta property="og:site_name" content="BuildYourPC">
<meta property="og:type" content="website">
<meta property="og:title" content="{!! $title !!}">
<meta property="og:description" content="{!! $text !!}">
<meta property="og:url" content="{!! $of('/<link rel="canonical" href="([^"]*)"/') ?? e(request()->fullUrl()) !!}">
<meta property="og:image" content="{!! $image ?: e(theme_asset('images/social.png')) !!}">
<meta property="og:image:width" content="{{ App\Services\SocialCard::WIDTH }}">
<meta property="og:image:height" content="{{ App\Services\SocialCard::HEIGHT }}">
<meta property="og:image:alt" content="{!! $image ? 'The parts of the build ' . $title : 'PC parts that go together' !!}">
<meta name="twitter:card" content="summary_large_image">
