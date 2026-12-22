{{-- Before the first paint: the theme the visitor chose, or the one of their system. Any [data-theme-toggle] button switches it. --}}
<script>
    (function () {
        var root = document.documentElement, system = matchMedia('(prefers-color-scheme: dark)');
        var saved = function () { try { return localStorage.getItem('theme'); } catch (e) { return null; } };
        // the colour scheme makes the page dark at once, before the styles are loaded
        var use = function (theme) { root.dataset.bsTheme = root.style.colorScheme = theme; };
        var apply = function () { use(saved() || (system.matches ? 'dark' : 'light')); };
        apply();
        system.addEventListener('change', apply);
        addEventListener('storage', apply);
        addEventListener('pageshow', apply); // "Back" may bring the page as it was left
        document.addEventListener('click', function (event) {
            if (!event.target.closest('[data-theme-toggle]')) return;
            use(root.dataset.bsTheme === 'dark' ? 'light' : 'dark');
            try { localStorage.setItem('theme', root.dataset.bsTheme); } catch (e) {}
        });
    })();
</script>
