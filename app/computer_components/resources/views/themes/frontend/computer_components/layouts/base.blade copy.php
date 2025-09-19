<!DOCTYPE html>
<html lang="en">
@include('themes.frontend.' . config('themes.frontend') . '.layouts.head')
<body>

    @include('themes.frontend.' . config('themes.frontend') . '.layouts.header')

    <main>
        <div class="container">
            <div class="row">
                <div class="col-12">
                    @include('themes.frontend.' . config('themes.frontend') . '.layouts.breadcrumbs')
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    @include('themes.frontend.' . config('themes.frontend') . '.layouts.alerts')
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    @include('themes.frontend.' . config('themes.frontend') . '.layouts.messages')
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    @include('themes.frontend.' . config('themes.frontend') . '.layouts.notifications')
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    @include('themes.frontend.' . config('themes.frontend') . '.layouts.sidebar')
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    @yield('content')
                </div>
            </div>
        </div>
    </main>

    @include('themes.frontend.' . config('themes.frontend') . '.layouts.footer')

    <script src="{{ theme_asset('js/app.js') }}"></script>
</body>
</html>
