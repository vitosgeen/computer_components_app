/*
 * The builder and the lists of parts without page reloads: their links and filters load the same page in the background
 * and only the changed parts of it are replaced. Without this script, or when a request fails, they open the page as usual.
 */
(function () {
    const root = document.querySelector('[data-live]');
    if (!root) return;

    const find = (selector) => root.querySelector(selector);
    const news = document.querySelector('[data-live-news]');
    let request = null;
    let scrolled = 0;
    const keepScroll = () => {
        clearTimeout(scrolled);
        history.replaceState({ y: scrollY }, '');
    };

    // the browser would restore the place on the page before the list is there
    history.scrollRestoration = 'manual';
    if (history.state?.y) scrollTo({ top: history.state.y, behavior: 'instant' });
    addEventListener('scroll', () => {
        clearTimeout(scrolled);
        scrolled = setTimeout(keepScroll, 150);
    }, { passive: true });
    addEventListener('pagehide', () => {
        keepScroll();
        stop(); // leaving for another page: a cut request must not lead back here
    });

    function stop() {
        request?.abort();
        request = null;
        root.removeAttribute('aria-busy');
    }

    async function open(url, { back = false, focus = null } = {}) {
        stop();
        const current = request = new AbortController();
        const search = find('[name=q]')?.value;
        root.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(url, { signal: current.signal });
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (!response.ok || !page.querySelector('[data-live]')) throw new Error(`The page answered ${response.status}`);
            if (current !== request) return;
            if (!back && response.url !== location.href) {
                keepScroll();
                history.pushState(null, '', response.url); // a filter may have a page of its own
            }
            request = null;
            root.removeAttribute('aria-busy');
            show(page, back, focus, search);
        } catch (error) {
            if (current.signal.aborted) return;
            stop();
            back ? location.reload() : location.assign(url);
        }
    }

    function show(page, back, focus, search) {
        const heading = find('h1').textContent;
        // what was typed into the search while the answer was on its way
        const field = document.activeElement?.name === 'q' && document.activeElement.value !== search ? document.activeElement : null;
        const typed = field && [field.value, field.selectionStart, field.selectionEnd];

        document.title = page.title;
        for (const part of root.querySelectorAll('[data-live-part]')) {
            const fresh = page.querySelector(`[data-live-part="${part.dataset.livePart}"]`).innerHTML;
            if (part.innerHTML !== fresh) part.innerHTML = fresh;
        }
        const message = `${find('h1').textContent}. ${(find('.count, .nothing')?.textContent ?? '').trim()}`;
        news.textContent = news.textContent === message ? `${message}\u00a0` : message; // the same words again are not read out

        if (back) {
            focusOn(find('h1'));
            scrollTo({ top: history.state?.y ?? 0, behavior: 'instant' });
        } else if (find('h1').textContent !== heading && !focus?.startsWith('.filters')) { // another step
            scrollTo({ top: 0, behavior: 'instant' });
            focusOn(find('h1'));
        } else if (typed && find('[name=q]')) {
            find('[name=q]').value = typed[0];
            find('[name=q]').focus({ preventScroll: true });
            find('[name=q]').setSelectionRange(typed[1], typed[2]);
        } else if (focus) {
            const target = find(focus);
            focusOn(target ?? find('h1'));
            if (target?.name === 'q') target.setSelectionRange(target.value.length, target.value.length);
            if (target?.matches('.count')) target.scrollIntoView({ block: 'start', behavior: 'instant' });
        }
    }

    function focusOn(element) {
        if (!element.matches('a, button, input, select')) element.tabIndex = -1;
        element.focus({ preventScroll: true });
    }

    root.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (!link || event.defaultPrevented || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        if (link.target || link.hash || link.origin !== location.origin || link.pathname !== location.pathname) return;
        event.preventDefault();
        const column = link.closest('.parts thead th');
        open(link.href, {
            focus: column ? `.parts thead th:nth-child(${column.cellIndex + 1}) a` : link.closest('.pagination') ? '.count' : 'h1',
        });
    });

    root.addEventListener('change', (event) => {
        if (event.target.matches('.filters select')) event.target.form.requestSubmit();
    });

    root.addEventListener('submit', (event) => {
        event.preventDefault();
        const url = new URL(event.target.action);
        for (const [name, value] of new FormData(event.target)) {
            if (value !== '') url.searchParams.set(name, value);
        }
        const name = document.activeElement?.name;
        open(url.href, { focus: name ? `.filters [name="${name}"]` : '.filters [type=submit]' });
    });

    addEventListener('popstate', () => {
        clearTimeout(scrolled);
        open(location.href, { back: true });
    });
})();

/* The Share buttons: the menu of the phone where there is one, else the address is copied. */
document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-share]');
    if (!button) return;
    const { share: url, title } = button.dataset;
    if (navigator.share && matchMedia('(pointer: coarse)').matches) {
        navigator.share({ title, url }).catch(() => {}); // the visitor closed the menu
        return;
    }
    try {
        await navigator.clipboard.writeText(url);
        button.setAttribute('aria-live', 'polite');
        button.textContent = 'Link copied';
        setTimeout(() => (button.textContent = 'Share'), 2500);
    } catch {
        prompt('Copy the link', url);
    }
});
