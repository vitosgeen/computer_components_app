/* Offers of a shop on the page of a part: they are asked for after the page is shown, because the shop may answer slowly. */
document.querySelectorAll('[data-offers]').forEach(async (place) => {
    place.setAttribute('aria-busy', 'true');
    try {
        const response = await fetch(place.dataset.offers);
        if (!response.ok) throw new Error(`The offers answered ${response.status}`);
        place.innerHTML = await response.text();
    } catch {
        place.innerHTML = '<p class="lead-text">The offers did not load. Reload the page to try again.</p>';
    }
    place.removeAttribute('aria-busy');
});
