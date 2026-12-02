/**
 * Headset model dialogs: a button with data-open-dialog="<id>" opens the
 * <dialog>, which loads its 3D preview only while it is open.
 */
document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-open-dialog]');
    if (opener) {
        document.getElementById(opener.dataset.openDialog)?.showModal();
        return;
    }

    // Clicking the backdrop (the dialog itself, outside its panel) closes it.
    if (event.target instanceof HTMLDialogElement) {
        event.target.close();
    }
});

const unmounts = new WeakMap();

const observer = new MutationObserver((mutations) => {
    for (const { target: dialog } of mutations) {
        const viewer = dialog.querySelector('[data-headset-viewer]');
        if (!viewer) continue;

        if (dialog.open && !unmounts.has(viewer)) {
            unmounts.set(viewer, null);
            import('./headset-viewer.js')
                .then(({ mountHeadset }) => {
                    if (!dialog.open) {
                        unmounts.delete(viewer);
                        return;
                    }
                    unmounts.set(viewer, mountHeadset(viewer, viewer.dataset.headsetViewer));
                })
                .catch(() => {
                    viewer.querySelector('[data-viewer-fallback]')?.classList.remove('hidden');
                });
        } else if (!dialog.open && unmounts.has(viewer)) {
            unmounts.get(viewer)?.();
            unmounts.delete(viewer);
        }
    }
});

for (const dialog of document.querySelectorAll('dialog')) {
    observer.observe(dialog, { attributes: true, attributeFilter: ['open'] });
}

/**
 * Headset shown on the home page: loaded when it comes into view, turnable
 * with the mouse, spinning on its own on touch screens.
 */
const heroHeadset = document.querySelector('[data-headset-hero]');
if (heroHeadset) {
    const visibility = new IntersectionObserver((entries) => {
        if (!entries.some((entry) => entry.isIntersecting)) return;
        visibility.disconnect();
        import('./headset-viewer.js')
            .then(({ mountHeadset }) => {
                mountHeadset(heroHeadset, heroHeadset.dataset.headsetHero, {
                    interactive: window.matchMedia('(pointer: fine)').matches,
                    autoRotateSpeed: 1.2,
                });
                heroHeadset.classList.add('is-loaded');
            })
            .catch(() => heroHeadset.querySelector('[data-viewer-fallback]')?.classList.remove('hidden'));
    });
    visibility.observe(heroHeadset);
}

/**
 * Admin tabs: on small screens they scroll sideways, so bring the current
 * one into view.
 */
document.querySelectorAll('[data-scroll-to-current]').forEach((nav) => {
    const current = nav.querySelector('[aria-current="page"]');
    if (current) {
        nav.scrollLeft = current.offsetLeft - (nav.clientWidth - current.offsetWidth) / 2;
    }
});

/**
 * Phone menu: close it with Escape or by tapping outside it.
 */
const mobileMenu = document.querySelector('[data-mobile-menu]');
if (mobileMenu) {
    document.addEventListener('click', (event) => {
        if (mobileMenu.open && !mobileMenu.contains(event.target)) {
            mobileMenu.open = false;
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && mobileMenu.open) {
            mobileMenu.open = false;
            mobileMenu.querySelector('summary')?.focus();
        }
    });
}

/**
 * Admin break form: the date field becomes a calendar of school days.
 */
document.querySelectorAll('[data-date-calendar]').forEach((root) => {
    import('./date-calendar.js').then(({ initDateCalendar }) => initDateCalendar(root));
});
