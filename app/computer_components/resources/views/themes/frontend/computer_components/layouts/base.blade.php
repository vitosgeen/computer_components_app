<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'BuildYourPC')</title>
    @include('theme-script')
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=onest:400,500,600,700,800&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="{{ theme_asset('css/theme.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('css/site.css') }}">
    @stack('head')
    @include(theme_path('frontend', 'partials.social'), ['head' => $__env->yieldPushContent('head')])
</head>

<body>
    @include(theme_path('frontend', 'layouts.nav'))

    <div class="site-content">
        @yield('content')
    </div>

    @include(theme_path('frontend', 'layouts.footer'))

    <script src="{{ theme_asset('js/app.js') }}"></script>
    @include(theme_path('frontend', 'partials.analytics'))
</body>

</html>
