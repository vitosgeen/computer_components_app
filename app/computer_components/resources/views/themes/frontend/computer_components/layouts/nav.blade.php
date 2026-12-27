<nav class="navbar navbar-expand-lg topbar" aria-label="Main">
    <div class="wrap">
        <a class="brand" href="{{ route('home') }}">
            <svg viewBox="0 0 36 36" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true">
                <rect x="6" y="6" width="24" height="24" rx="3"/>
                <path d="M11 6V2M15.7 6V2M20.3 6V2M25 6V2M11 34v-4M15.7 34v-4M20.3 34v-4M25 34v-4M6 11H2M6 15.7H2M6 20.3H2M6 25H2M34 11h-4M34 15.7h-4M34 20.3h-4M34 25h-4"/>
            </svg>
            BuildYourPC
        </a>
        <button class="navbar-toggler d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Menu">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav">
                <li class="nav-item"><a @class(['nav-link', 'active' => request()->routeIs('builder')]) href="{{ route('builder') }}" @if (request()->routeIs('builder')) aria-current="page" @endif>Builder</a></li>
                <li class="nav-item"><a @class(['nav-link', 'active' => request()->routeIs('builds.*') && ! request()->routeIs('builds.mine')]) href="{{ route('builds.index') }}" @if (request()->routeIs('builds.index')) aria-current="page" @endif>Builds</a></li>
                @php($openKind = request()->routeIs('parts', 'part') ? request()->route('kind') : null)
                <li class="nav-item dropdown">
                    <button @class(['nav-link dropdown-toggle', 'active' => $openKind]) type="button" data-bs-toggle="dropdown" aria-expanded="false">Parts</button>
                    <ul class="dropdown-menu">
                        @foreach (\App\Services\Builder\PartPage::KINDS as $menuKind => $slot)
                            <li><a @class(['dropdown-item', 'active' => $openKind === $menuKind]) href="{{ route('parts', $menuKind) }}" @if ($openKind === $menuKind) aria-current="true" @endif>
                                @include(theme_path('frontend', 'partials.builder.icon'))
                                {{ ucfirst(\App\Services\Builder\PartPage::plural($menuKind)) }}
                            </a></li>
                        @endforeach
                    </ul>
                </li>
            </ul>
            <div class="topbar-actions">
                <button class="theme-toggle" type="button" data-theme-toggle aria-label="Switch between light and dark theme">
                    <svg class="only-light" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.500z"/></svg>
                    <svg class="only-dark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2.500v2M12 19.500v2M2.5 12h2M19.5 12h2M5.3 5.300l1.4 1.400M17.3 17.300l1.4 1.400M18.7 5.300l-1.4 1.400M6.7 17.300l-1.4 1.4"/></svg>
                </button>
                @auth
                    <div class="dropdown">
                        <button class="nav-link dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Account</button>
                        <ul class="dropdown-menu dropdown-menu-lg-end">
                            <li><a class="dropdown-item" href="{{ route('builds.mine') }}" @if (request()->routeIs('builds.mine')) aria-current="page" @endif>My builds</a></li>
                            @can('admin')
                                <li><a class="dropdown-item" href="{{ route('manufacturers.index') }}">Admin panel</a></li>
                            @endcan
                            <li>
                                <form method="post" action="{{ route('logout') }}">
                                    @csrf
                                    <button class="dropdown-item" type="submit">Sign out</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @else
                    @if (config('services.google.client_id'))
                        <a class="nav-link" href="{{ route('sign-in') }}" rel="nofollow">Sign in</a>
                    @endif
                @endauth
                <a class="btn btn-primary" href="{{ route('builder') }}">Start a build</a>
            </div>
        </div>
    </div>
</nav>
