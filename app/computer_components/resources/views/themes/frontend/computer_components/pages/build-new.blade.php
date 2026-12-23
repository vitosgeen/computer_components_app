@extends(theme_path('frontend', 'layouts.base'))

@section('title', 'Save your build | BuildYourPC')

@push('head')
    <meta name="robots" content="noindex">
    <link rel="stylesheet" href="{{ theme_asset('css/part.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('css/builds.css') }}">
@endpush

@section('content')
<main class="wrap part-page">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('builder', $build->ids() + ['step' => 'summary']) }}">Your build</a></nav>
    <h1>Save your build</h1>
    <p class="lead-text">It gets a page of its own in <a href="{{ route('builds.index') }}">Builds</a>, and everyone can see it. You cannot change or delete it later.</p>
    <div class="post-new">
        <form method="post" action="{{ route('builds.store') }}">
            @csrf
            @foreach ($build->ids() as $slot => $id)
                <input type="hidden" name="{{ $slot }}" value="{{ $id }}">
            @endforeach
            <label class="post-trap" aria-hidden="true">Website <input name="website" tabindex="-1" autocomplete="off"></label>
            <div>
                <label for="title">Title</label>
                <input @class(['form-control', 'is-invalid' => $errors->has('title')]) id="title" name="title" value="{{ is_string($old = old('title')) ? $old : $title }}" minlength="3" maxlength="80" required @error('title') aria-describedby="title-error" @enderror>
                @error('title')
                    <p class="post-error" id="title-error">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="comment">Comment <span>(optional)</span></label>
                <textarea @class(['form-control', 'is-invalid' => $errors->has('comment')]) id="comment" name="comment" rows="5" maxlength="1000" placeholder="What is it for, and why these parts?" @error('comment') aria-describedby="comment-error" @enderror>{{ is_string($old = old('comment')) ? $old : '' }}</textarea>
                @error('comment')
                    <p class="post-error" id="comment-error">{{ $message }}</p>
                @enderror
            </div>
            <button class="btn btn-primary" type="submit">Save build</button>
        </form>
        <dl class="specs">
            @foreach ($build->ids() as $slot => $id)
                <div><dt>{{ $names[$slot] }}</dt><dd>{{ $build->title($slot) }}</dd></div>
            @endforeach
        </dl>
    </div>
</main>
@endsection
