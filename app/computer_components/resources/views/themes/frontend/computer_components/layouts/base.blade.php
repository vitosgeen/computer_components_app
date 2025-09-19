<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Computer Components</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>

<body>

    @include('themes.frontend.' . config('themes.frontend') . '.layouts.nav')
    @include('themes.frontend.' . config('themes.frontend') . '.layouts.header')

    <div class="row">
        <div class="col-12">
            @yield('content')
        </div>
    </div>

    @include('themes.frontend.' . config('themes.frontend') . '.layouts.footer')

    <script src="{{ theme_asset('js/app.js') }}"></script>
</body>

</html>