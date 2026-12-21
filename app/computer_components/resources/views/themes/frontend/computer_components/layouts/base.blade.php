<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'BuildYourPC')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    @stack('head')
</head>

<body>

    @include('themes.frontend.' . config('themes.frontend') . '.layouts.nav')
    @include('themes.frontend.' . config('themes.frontend') . '.layouts.header')

    <div class="row mx-0">
        <div class="col-12 px-0">
            @yield('content')
        </div>
    </div>

    @include('themes.frontend.' . config('themes.frontend') . '.layouts.footer')

    <script src="{{ theme_asset('js/app.js') }}"></script>
</body>

</html>