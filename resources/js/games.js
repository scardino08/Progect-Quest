/**
 * Games page: filter by genre with a smooth re-layout, and cards that
 * tilt towards the pointer like an object in VR.
 */
export function initGames(root) {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const cards = [...root.querySelectorAll('[data-game]')];
    const chips = [...root.querySelectorAll('[data-genre-filter]')];

    const applyFilter = (genre) => {
        for (const chip of chips) {
            chip.setAttribute('aria-pressed', String(chip.dataset.genreFilter === genre));
        }
        for (const card of cards) {
            card.hidden = genre !== '' && card.dataset.genre !== genre;
        }
    };

    for (const chip of chips) {
        chip.addEventListener('click', () => {
            const genre = chip.dataset.genreFilter;
            if (!reduceMotion && document.startViewTransition) {
                document.startViewTransition(() => applyFilter(genre));
            } else {
                applyFilter(genre);
            }
        });
    }

    if (reduceMotion || !window.matchMedia('(hover: hover)').matches) {
        return;
    }

    for (const card of cards) {
        const inner = card.querySelector('.game-card-inner');

        card.addEventListener('pointermove', (event) => {
            const rect = card.getBoundingClientRect();
            const x = (event.clientX - rect.left) / rect.width;
            const y = (event.clientY - rect.top) / rect.height;
            card.classList.add('is-tilting');
            inner.style.setProperty('--tilt-y', `${(x - 0.5) * 12}deg`);
            inner.style.setProperty('--tilt-x', `${(0.5 - y) * 10}deg`);
            inner.style.setProperty('--glare-x', `${x * 100}%`);
            inner.style.setProperty('--glare-y', `${y * 100}%`);
        });

        card.addEventListener('pointerleave', () => {
            card.classList.remove('is-tilting');
            inner.style.setProperty('--tilt-x', '0deg');
            inner.style.setProperty('--tilt-y', '0deg');
        });
    }
}
