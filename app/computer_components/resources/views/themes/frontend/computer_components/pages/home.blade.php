@extends('themes.frontend.' . config('themes.frontend') . '.layouts.base')

@section('title', 'Home Page')

@push('head')
    <link rel="stylesheet" href="{{ theme_asset('css/tile.css') }}">
@endpush

@section('content')
<div class="container">
    <div class="row">
        <div class="col-12">
            <!-- Step 1 -->
            <h2 class="text-center mb-4">Choose Your Components for Start</h2>
            <div class="row">
                <div class="col-12 text-center mb-4">
                    <h3>Available Manufacturers</h3>
                    <div class="d-flex justify-content-center flex-wrap gap-3">
                        @foreach($manufacturers as $manufacturer)
                                <a href="{{ route('builder', ['step' => 'board', 'maker' => $manufacturer->id]) }}" class="text-decoration-none text-dark-hover">
                            <div class="p-2 border rounded text-center" style="width: 120px;">
                                @include(theme_path('frontend', 'partials.builder.tile'), ['slot' => null, 'maker' => $manufacturer->name])
                                <p class="mb-0">{{ $manufacturer->name }}</p>
                            </div>
                                </a>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="row g-4">
            <div class="col-md-6">
                <div class="card h-100 text-center">
                <div class="card-body">
                    <a href="{{ route('builder', ['step' => 'board']) }}" class="d-block mb-3 text-decoration-none">
                        <img src="<?php echo theme_asset('images/motherboard.png'); ?>" alt="Motherboard" class="mb-3" />
                        <h5 class="card-title">Start with Motherboard</h5>
                        <p class="card-text">Pick a base platform</p>
                    </a>
                </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100 text-center">
                <div class="card-body">
                    <a href="{{ route('builder') }}" class="d-block mb-3 text-decoration-none">
                        <img src="<?php echo theme_asset('images/cpu.png'); ?>" alt="CPU" class="mb-3" />
                        <h5 class="card-title">Start with CPU</h5>
                        <p class="card-text">Choose the heart of your build</p>
                    </a>
                </div>
                </div>
            </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <!-- Step 2 -->
            <div class="mt-5">
            <h2 class="text-center mb-4">Select Your Budget Range</h2>
            <div class="d-flex justify-content-center flex-wrap gap-3">
                <button class="btn btn-outline-primary">Under $500</button>
                <button class="btn btn-outline-primary">$500 - $1000</button>
                <button class="btn btn-outline-primary">$1000 - $1500</button>
                <button class="btn btn-outline-primary">$1500+</button>
            </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <!-- Step 3 -->
            <div class="mt-5">
            <h2 class="text-center mb-4">Example Builds</h2>
            <div class="row g-4">
                <div class="col-md-4">
                <div class="card h-100 text-center">
                    <div class="card-body">
                    <h5 class="card-title">Budget Gaming PC</h5>
                    <p class="card-text">Great for 1080p gaming under $700</p>
                    </div>
                </div>
                </div>
                <div class="col-md-4">
                <div class="card h-100 text-center">
                    <div class="card-body">
                    <h5 class="card-title">Streaming & Gaming Rig</h5>
                    <p class="card-text">Balanced system around $1200</p>
                    </div>
                </div>
                </div>
                <div class="col-md-4">
                <div class="card h-100 text-center">
                    <div class="card-body">
                    <h5 class="card-title">Creator Powerhouse</h5>
                    <p class="card-text">For editing, rendering and multitasking</p>
                    </div>
                </div>
                </div>
            </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <!-- Highlights -->
            <div class="my-5">
            <h2 class="text-center mb-4">Why Use BuildYourPC?</h2>
            <div class="row text-center g-4">
                <div class="col-md-4">
                <div class="card h-100 border-0">
                    <div class="card-body">
                    <img src="https://img.icons8.com/ios-filled/50/000000/easy.png" alt="Easy" class="mb-2"/>
                    <h5 class="card-title">User-Friendly</h5>
                    <p class="card-text">Intuitive design makes it simple for beginners.</p>
                    </div>
                </div>
                </div>
                <div class="col-md-4">
                <div class="card h-100 border-0">
                    <div class="card-body">
                    <img src="https://img.icons8.com/ios-filled/50/000000/checked--v1.png" alt="Compatible" class="mb-2"/>
                    <h5 class="card-title">Smart Compatibility</h5>
                    <p class="card-text">No more guessing—everything just fits.</p>
                    </div>
                </div>
                </div>
                <div class="col-md-4">
                <div class="card h-100 border-0">
                    <div class="card-body">
                    <img src="https://img.icons8.com/ios-filled/50/000000/speed.png" alt="Performance" class="mb-2"/>
                    <h5 class="card-title">Performance Optimized</h5>
                    <p class="card-text">Balanced builds tailored to your budget.</p>
                    </div>
                </div>
                </div>
            </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <!-- Build Preview -->
            <div class="my-5">
            <h2 class="text-center mb-4">Your Build Preview</h2>
            <div class="table-responsive">
                <table class="table table-bordered text-center">
                <thead class="table-light">
                    <tr>
                    <th>Component</th>
                    <th>Selection</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td>CPU</td><td><em>Not selected</em></td></tr>
                    <tr><td>Motherboard</td><td><em>Not selected</em></td></tr>
                    <tr><td>RAM</td><td><em>Not selected</em></td></tr>
                    <tr><td>GPU</td><td><em>Not selected</em></td></tr>
                    <tr><td>Storage</td><td><em>Not selected</em></td></tr>
                </tbody>
                </table>
            </div>
            </div>
        </div>
    </div>
</div>

<div class="container">
    <div class="row">

        <!-- Sidebar Leagues -->
        <aside class="col-md-3 mb-4">
            <div class="list-group" id="league-filters">
                <!-- League filters will load here -->
            </div>
        </aside>

        <!-- Match List -->
        <div class="col-md-9">
            <div class="row g-4" id="match-list">
                <!-- Matches will load here dynamically -->
            </div>
        </div>

    </div>
</div>
@endsection