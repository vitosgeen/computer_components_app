{{--
    Google Analytics with the consent for it, see analytics.js. Not for admins, who would be counted as visitors, nor on pages
    with the section "uncounted": the title of a private build is not for Google.
--}}
@if (config('services.google.analytics_id') && ! auth()->user()?->can('admin') && ! $__env->hasSection('uncounted'))
    <section class="consent" aria-label="Analytics" data-consent hidden>
        <p>May we count visits with Google Analytics? It uses cookies. The site works the same without it. <a href="{{ route('privacy') }}#analytics">What is counted</a></p>
        <div>
            <button class="btn btn-outline-primary" type="button" data-analytics="no">No, thanks</button>
            <button class="btn btn-outline-primary" type="button" data-analytics="yes">Allow</button>
        </div>
    </section>
    <script src="{{ theme_asset('js/analytics.js') }}" data-id="{{ config('services.google.analytics_id') }}"></script>
@endif
