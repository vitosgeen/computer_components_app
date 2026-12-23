@extends(theme_path('frontend', 'layouts.base'))

@section('title', 'BuildYourPC: choose parts that go together')

@push('head')
    <link rel="stylesheet" href="{{ theme_asset('css/home.css') }}">
@endpush

@section('content')
<main class="home">
    <section class="hero">
        <div class="wrap">
            <div class="hero-text">
                <h1>Build your <span>perfect PC.</span></h1>
                <p>Choose components, check compatibility and build within your budget.</p>
                <div class="hero-actions">
                    <a class="btn btn-primary" href="{{ route('builder') }}">Start building @include(theme_path('frontend', 'partials.arrow'))</a>
                    <a class="btn btn-outline-primary" href="#builds">Explore builds</a>
                </div>
            </div>
            @include(theme_path('frontend', 'partials.photo'), ['name' => 'hero', 'class' => 'hero-photo', 'width' => 652, 'height' => 378])
        </div>
    </section>

    <div class="wrap">
        <section>
            <h2>Choose your starting point</h2>
            <div class="starts">
                <a class="start panel" href="{{ route('builder', ['step' => 'board']) }}">
                    @include(theme_path('frontend', 'partials.photo'), ['name' => 'start-board', 'width' => 272, 'height' => 152])
                    <span>Start with<br>motherboard @include(theme_path('frontend', 'partials.arrow'))</span>
                </a>
                <a class="start panel" href="{{ route('builder', ['step' => 'cpu']) }}">
                    @include(theme_path('frontend', 'partials.photo'), ['name' => 'start-cpu', 'width' => 272, 'height' => 152])
                    <span>Start with<br>CPU @include(theme_path('frontend', 'partials.arrow'))</span>
                </a>
                @foreach (['memory' => 'memory you have', 'storage' => 'a drive you have'] as $slot => $name)
                    <a class="start start-small panel" href="{{ route('builder', ['step' => $slot]) }}">
                        @include(theme_path('frontend', 'partials.builder.icon'))
                        <span>Start with {{ $name }} @include(theme_path('frontend', 'partials.arrow'))</span>
                    </a>
                @endforeach
            </div>
        </section>

        <ul class="makers" aria-label="Motherboard manufacturers">
            @foreach ($manufacturers as $manufacturer)
                @php($logo = 'images/home/makers/' . Str::slug($manufacturer->name) . '.webp')
                <li>
                    <a href="{{ route('builder', ['step' => 'board', 'maker' => $manufacturer->id]) }}">
                        @if ($size = @getimagesize(public_path('themes/frontend/' . config('themes.frontend') . "/$logo")))
                            <span class="maker-logo" style="--logo: url('{{ theme_asset($logo) }}'); aspect-ratio: {{ $size[0] }} / {{ $size[1] }}"></span>
                            <span class="visually-hidden">{{ $manufacturer->name }}</span>
                        @else
                            {{ $manufacturer->name }}
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>

        <section class="budget panel">
            <h2>Choose your budget</h2>
            <div class="budget-ranges">
                <a class="btn btn-outline-primary" href="#build-budget">Under $1000</a>
                <a class="btn btn-outline-primary" href="#build-streaming">$1000 – $1500</a>
                <a class="btn btn-outline-primary" href="#build-creator">$1500+</a>
            </div>
        </section>

        <section id="builds">
            <h2>Build inspiration</h2>
            <div class="builds">
                @foreach ($examples as $name => $example)
                    <article class="build panel" id="build-{{ $name }}">
                        @include(theme_path('frontend', 'partials.photo'), ['name' => "build-$name", 'width' => 311, 'height' => 180])
                        <div class="build-text">
                            <h3>{{ $example['title'] }}</h3>
                            <p>{{ $example['text'] }}</p>
                            <a href="{{ $example['url'] }}" aria-label="View build: {{ $example['title'] }}">View build @include(theme_path('frontend', 'partials.arrow'))</a>
                        </div>
                    </article>
                @endforeach
            </div>
            <p class="all-builds"><a href="{{ route('builds.index') }}">Builds from visitors</a></p>
        </section>

        <section class="reasons">
            <div class="reason">
                <svg viewBox="0 0 36 36" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round" aria-hidden="true"><path d="M7 4l21 17-10 1.500L11.5 31z"/><path d="M18 22.500l5 9" stroke-linecap="round"/></svg>
                <div><h3>Easy to use</h3><p>Intuitive design makes it simple for beginners.</p></div>
            </div>
            <div class="reason">
                <svg viewBox="0 0 36 36" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 3l13 4.500v9.500c0 8-5.5 13-13 16-7.5-3-13-8-13-16V7.500z"/><path d="M12 18l4.5 4.5 8-9"/></svg>
                <div><h3>Smart compatibility</h3><p>No more guessing—everything just fits.</p></div>
            </div>
            <div class="reason">
                <svg viewBox="0 0 36 36" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 4l15 8-15 8-15-8z"/><path d="M3 18l15 8 15-8M3 24l15 8 15-8"/></svg>
                <div><h3>Balanced performance</h3><p>Balanced builds tailored to your budget.</p></div>
            </div>
        </section>
    </div>
</main>
@endsection
