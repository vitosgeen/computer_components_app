/*
 * Prices in the lists of parts. The shop allows few requests a day, so only the rows that stay on the screen for a moment
 * ask for theirs, a few at a time. The parts of a build all ask, for the total. app.js replaces the lists, so new rows are looked for after every change.
 */
(function () {
    const root = document.querySelector('[data-live], [data-prices]');
    if (!root) return;

    const known = new Map(); // address => price, so that a row seen again shows it at once
    const KEPT = 30 * 60 * 1000; // the server knows newer ones after that
    let silence = 0; // no questions before this moment: the server had too many
    let scrolling = 0;
    const visible = new Set();
    const asked = new Set();
    const tried = new WeakSet(); // a row is asked about once, new ones come when the list changes
    const AT_ONCE = 3;

    const observer = new IntersectionObserver((entries) => {
        for (const { target, isIntersecting } of entries) {
            isIntersecting ? visible.add(target) : visible.delete(target);
        }
        clearTimeout(scrolling);
        scrolling = setTimeout(() => {
            scrolling = 0;
            ask();
        }, 400);
    });

    function isKnown(link) {
        return Date.now() - known.get(link.dataset.price)?.at < KEPT;
    }

    function show(link) {
        link.innerHTML = known.get(link.dataset.price).price;
        link.hidden = false;
    }

    function find() {
        for (const place of visible) {
            if (!place.isConnected) visible.delete(place);
        }
        for (const place of root.querySelectorAll('.part-price')) {
            const link = place.firstElementChild;
            if (!link.hidden || tried.has(place)) continue;
            if (isKnown(link)) {
                show(link);
            } else if (place.closest('.summary')) {
                visible.add(place);
            } else {
                observer.observe(place);
            }
        }
        total();
        ask();
    }

    /* The sum of the cheapest offers, once all parts were asked about; it tells how many of them have one. eBay does not allow average prices. */
    function total() {
        const place = root.querySelector('[data-total]');
        if (!place) return;
        const links = [...root.querySelectorAll('.summary .part-price > a')];
        let text = '';
        if (links.every((link) => !link.hidden)) {
            const costs = links.map((link) => link.querySelector('[data-cost]')).filter(Boolean);
            const unknown = costs.filter((cost) => cost.dataset.shipping === '').length;
            const sum = costs.reduce((all, { dataset }) => all + Number(dataset.cost) + Number(dataset.shipping), 0);
            const dollars = sum.toLocaleString('en-US', { style: 'currency', currency: 'USD' });
            const shipping = unknown === 0 ? 'with shipping' : `+ shipping of ${unknown === 1 ? 'one part' : `${unknown} parts`}`;
            const found = costs.length === links.length ? 'Total on eBay:' : `${costs.length} of ${links.length} parts found on eBay:`;
            text = costs.length ? `${found} <strong>${dollars}</strong> ${shipping}` : 'None of these parts found on eBay.';
        }
        if (place.dataset.total !== text) { // a change calls find() again
            place.dataset.total = text;
            place.innerHTML = text;
        }
    }

    function ask() {
        if (scrolling || Date.now() < silence) return;
        for (const place of visible) {
            const link = place.firstElementChild;
            const url = link.dataset.price;
            if (asked.size >= AT_ONCE) return;
            if (!place.isConnected || !link.hidden || asked.has(url)) continue;
            load(url, place);
        }
    }

    async function load(url, place) {
        asked.add(url);
        tried.add(place);
        try {
            const response = await fetch(url);
            const price = response.ok ? (await response.text()).trim() : '';
            if (price) known.set(url, { price, at: Date.now() });
            if (response.status === 429) {
                silence = Date.now() + 60000;
                setTimeout(ask, 60000);
                asked.delete(url);
                return; // it stays among the visible ones and asks again
            }
        } catch {
            // the list is of use without prices
        }
        asked.delete(url);
        visible.delete(place);
        observer.unobserve(place);
        root.querySelectorAll('.part-price > [hidden]').forEach((link) => isKnown(link) && show(link));
        total();
        ask();
    }

    new MutationObserver(find).observe(root, { childList: true, subtree: true });
    find();
})();
