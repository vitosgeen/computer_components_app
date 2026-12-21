{{-- Before the first paint: the theme the visitor chose, or the one of their system. Any [data-theme-toggle] button switches it. --}}
<script>
    (function () {
        var root = document.documentElement, system = matchMedia('(prefers-color-scheme: dark)');
        var saved = function () { try { return localStorage.getItem('theme'); } catch (e) { return null; } };
        var apply = function () { root.dataset.bsTheme = saved() || (system.matches ? 'dark' : 'light'); };
        apply();
        system.addEventListener('change', apply);
        addEventListener('storage', apply);
        document.addEventListener('click', function (event) {
            if (!event.target.closest('[data-theme-toggle]')) return;
            root.dataset.bsTheme = root.dataset.bsTheme === 'dark' ? 'light' : 'dark';
            try { localStorage.setItem('theme', root.dataset.bsTheme); } catch (e) {}
        });
    })();
</script>
