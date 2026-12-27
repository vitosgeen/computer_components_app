{{-- Cards of saved builds: $builds and their $photos --}}
<ul class="posts">
    @foreach ($builds as $saved)
        <li class="post">
            <div class="post-photo">
                @isset($photos[$saved->id])
                    <img src="{{ $photos[$saved->id] }}" alt="" loading="lazy" onerror="this.remove()">
                @endisset
            </div>
            <div class="post-text">
                <h2><a href="{{ $saved->url() }}">{{ $saved->title }}</a></h2>
                <ul>
                    @foreach (['cpu', 'gpu', 'board', 'memory'] as $slot)
                        @isset($saved->parts[$slot])
                            <li>{{ $saved->parts[$slot]['name'] }}</li>
                        @endisset
                    @endforeach
                </ul>
                <time datetime="{{ $saved->created_at->toDateString() }}">{{ $saved->created_at->format('j F Y') }}</time>
                @if ($saved->is_private)
                    <span class="post-private">Private</span>
                @endif
            </div>
        </li>
    @endforeach
</ul>
