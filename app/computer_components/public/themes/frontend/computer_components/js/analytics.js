/*
 * Google Analytics, loaded only when the visitor may be counted. Visitors from the USA are counted until they turn it off on
 * the privacy page; all others, whose laws may want it, are asked first. A browser that asks not to be tracked is not counted.
 */
(function () {
    const id = document.currentScript.dataset.id;
    const banner = document.querySelector('[data-consent]');
    const USA = /^(US\/|America\/(New_York|Detroit|Chicago|Denver|Boise|Phoenix|Los_Angeles|Anchorage|Juneau|Sitka|Metlakatla|Yakutat|Nome|Adak|Menominee|Indiana\/|Kentucky\/|North_Dakota\/|Indianapolis$|Louisville$|Fort_Wayne$)|Pacific\/Honolulu$)/;
    let running = false;

    let choice = null; // 'yes' or 'no', once the visitor has answered
    try {
        choice = localStorage.getItem('analytics');
    } catch {
        // storage is turned off: the answer holds for this page only
    }

    function isAllowed() {
        if (choice) return choice === 'yes';
        return !navigator.globalPrivacyControl && USA.test(Intl.DateTimeFormat().resolvedOptions().timeZone ?? '');
    }

    function gtag() {
        dataLayer.push(arguments);
    }

    function start() {
        window[`ga-disable-${id}`] = false;
        if (running) return;
        running = true;
        window.dataLayer = window.dataLayer || [];
        gtag('consent', 'default', { analytics_storage: 'granted', ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied' });
        gtag('js', new Date());
        const settings = { allow_google_signals: false, allow_ad_personalization_signals: false, cookie_expires: 180 * 24 * 60 * 60 };
        // the address of our own page before this one may have the title of a private build
        if (document.referrer.startsWith(`${location.origin}/`)) settings.page_referrer = `${location.origin}/`;
        gtag('config', id, settings);
        const script = document.createElement('script');
        script.async = true;
        script.src = `https://www.googletagmanager.com/gtag/js?id=${id}`;
        document.head.append(script);
    }

    function stop() {
        window[`ga-disable-${id}`] = true;
        const parts = location.hostname.split('.');
        for (const name of document.cookie.split('; ').map((cookie) => cookie.split('=')[0]).filter((name) => /^_ga(_|$)/.test(name))) {
            document.cookie = `${name}=; path=/; max-age=0`;
            for (let i = 0; i < parts.length - 1; i++) document.cookie = `${name}=; path=/; domain=.${parts.slice(i).join('.')}; max-age=0`;
        }
    }

    function track(name, details = {}) {
        if (running && isAllowed()) gtag('event', name, details);
    }

    /* The buttons of the privacy page. */
    function showState() {
        const state = document.querySelector('[data-analytics-state]');
        if (!state) return;
        state.firstElementChild.textContent = isAllowed() ? 'You are counted now.' : 'You are not counted now.';
        const button = state.querySelector('button');
        button.dataset.analytics = isAllowed() ? 'no' : 'yes';
        button.textContent = isAllowed() ? 'Do not count me' : 'Count me';
        state.hidden = false;
    }

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-analytics]');
        if (button) {
            choice = button.dataset.analytics;
            try {
                localStorage.setItem('analytics', choice);
            } catch {
                // as above
            }
            if (banner.contains(button)) { // the focus would go to the top of the page with it
                const main = document.querySelector('main');
                main?.setAttribute('tabindex', '-1');
                main?.focus({ preventScroll: true });
            }
            banner.hidden = true;
            choice === 'yes' ? start() : stop();
            showState();
            return;
        }
        const link = event.target.closest('a[href]');
        if (link && /(^|\.)ebay\.com$/.test(link.hostname)) track('ebay_click', { link_url: link.href.split('?')[0] });
        if (event.target.closest('[data-share]')) track('share_build');
    }, true);

    if (isAllowed()) {
        start();
    } else if (choice === 'no' || navigator.globalPrivacyControl) {
        stop();
    } else {
        banner.hidden = false;
    }
    showState();

    if (document.querySelector('[data-new-build]')) track('build_saved');
    let ready = null;
    const root = document.querySelector('[data-live]');
    const look = () => {
        const build = root.querySelector('[data-ready]')?.dataset.ready;
        if (build && build !== ready) track('build_ready');
        ready = build ?? ready;
    };
    if (root) {
        new MutationObserver(look).observe(root, { childList: true, subtree: true });
        look();
    }
})();
