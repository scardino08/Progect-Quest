/**
 * Month calendar for the admin break form. It replaces the plain date field
 * with a grid of school days (Monday to Friday): only the lesson days of the
 * chosen class can be picked, and days that already have breaks show a dot.
 */

const WEEKDAYS = ['Lun', 'Mar', 'Mer', 'Gio', 'Ven'];
const monthFormat = new Intl.DateTimeFormat('it-IT', { month: 'long', year: 'numeric' });
const dayFormat = new Intl.DateTimeFormat('it-IT', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });

/** "2026-12-07" as a local date at midnight. */
const parse = (iso) => {
    const [y, m, d] = iso.split('-').map(Number);
    return new Date(y, m - 1, d);
};

const iso = (date) =>
    `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;

/** ISO weekday: 1 = Monday ... 7 = Sunday. */
const isoWeekday = (date) => ((date.getDay() + 6) % 7) + 1;

const capitalise = (text) => text.charAt(0).toUpperCase() + text.slice(1);

export function initDateCalendar(root) {
    const config = JSON.parse(root.dataset.config);
    const input = root.querySelector('[data-date-input]');
    const label = root.querySelector('[data-date-calendar-label]');
    const classSelect = document.querySelector(config.classSelect);
    const min = parse(config.min);
    const max = parse(config.max);

    let selected = input.value ? parse(input.value) : null;
    let shown = new Date((selected ?? min).getFullYear(), (selected ?? min).getMonth(), 1);

    const classId = () => classSelect?.value ?? '';
    const lessonDays = () => (config.schoolDays[classId()] ?? [1, 2, 3, 4, 5]).map(Number);
    const breaksOn = (date) => config.breakDays[classId()]?.[iso(date)] ?? 0;
    const canPick = (date) => date >= min && date <= max && lessonDays().includes(isoWeekday(date));

    // The date field becomes hidden: the calendar sets its value.
    input.type = 'hidden';
    label.removeAttribute('for');
    label.id = `${input.id}-etichetta`;

    const panel = document.createElement('div');
    panel.className = 'rounded-md border-2 border-black p-3 dark:border-marker';
    panel.innerHTML = `
        <div class="flex items-center justify-between gap-2">
            <button type="button" class="btn-secondary size-11 p-0" data-prev aria-label="Mese precedente">
                <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.8 15.2a.75.75 0 0 1-1.06 0l-4.67-4.67a.75.75 0 0 1 0-1.06l4.67-4.67a.75.75 0 1 1 1.06 1.06L8.66 10l4.14 4.14a.75.75 0 0 1 0 1.06Z" clip-rule="evenodd"/></svg>
            </button>
            <p class="font-display text-base font-bold" data-month aria-live="polite"></p>
            <button type="button" class="btn-secondary size-11 p-0" data-next aria-label="Mese successivo">
                <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.2 4.8a.75.75 0 0 1 1.06 0l4.67 4.67a.75.75 0 0 1 0 1.06l-4.67 4.67a.75.75 0 1 1-1.06-1.06L11.34 10 7.2 5.86a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
            </button>
        </div>
        <div class="mt-3 grid grid-cols-5 gap-1 text-center text-xs font-bold text-ink/55 dark:text-white/55" aria-hidden="true">
            ${WEEKDAYS.map((day) => `<span>${day}</span>`).join('')}
        </div>
        <div class="mt-1 grid grid-cols-5 gap-1" role="group" aria-labelledby="${label.id}" data-grid></div>
        <p class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-ink/60 dark:text-white/60">
            <span class="inline-flex items-center gap-1.5"><span class="size-1.5 rounded-full bg-current"></span>ha già delle pause</span>
            <span>I giorni grigi non sono di lezione per questa classe.</span>
        </p>
    `;
    const chosen = document.createElement('p');
    chosen.className = 'text-sm font-bold';
    chosen.setAttribute('aria-live', 'polite');
    root.append(panel, chosen);

    const grid = panel.querySelector('[data-grid]');
    const monthTitle = panel.querySelector('[data-month]');
    const prev = panel.querySelector('[data-prev]');
    const next = panel.querySelector('[data-next]');

    const firstPickable = () => {
        for (let day = new Date(min); day <= max; day.setDate(day.getDate() + 1)) {
            if (canPick(day)) return new Date(day);
        }
        return null;
    };

    const select = (date, focus = false) => {
        selected = date;
        input.value = date ? iso(date) : '';
        if (date && (date.getMonth() !== shown.getMonth() || date.getFullYear() !== shown.getFullYear())) {
            shown = new Date(date.getFullYear(), date.getMonth(), 1);
        }
        render();
        if (focus) grid.querySelector('[aria-pressed="true"]')?.focus();
    };

    function render() {
        monthTitle.textContent = capitalise(monthFormat.format(shown));
        prev.disabled = new Date(shown.getFullYear(), shown.getMonth(), 0) < min;
        next.disabled = new Date(shown.getFullYear(), shown.getMonth() + 1, 1) > max;

        const cells = [];
        const first = new Date(shown.getFullYear(), shown.getMonth(), 1);
        const last = new Date(shown.getFullYear(), shown.getMonth() + 1, 0);

        // Empty cells before the first weekday of the month.
        const firstWeekday = isoWeekday(first);
        if (firstWeekday <= 5) {
            for (let i = 1; i < firstWeekday; i++) cells.push('<span></span>');
        }

        for (let day = new Date(first); day <= last; day.setDate(day.getDate() + 1)) {
            if (isoWeekday(day) > 5) continue;
            const dayIso = iso(day);
            const breaks = breaksOn(day);
            const isToday = dayIso === iso(new Date());
            const isSelected = selected && dayIso === iso(selected);
            const dot = breaks ? '<span class="absolute bottom-1 left-1/2 size-1.5 -translate-x-1/2 rounded-full bg-current"></span>' : '';
            const name = capitalise(dayFormat.format(day));
            const note = breaks ? `, ${breaks === 1 ? '1 pausa già prenotata' : `${breaks} pause già prenotate`}` : '';

            if (!canPick(day)) {
                cells.push(`<span class="relative flex h-11 items-center justify-center rounded-md text-sm text-ink/25 line-through decoration-ink/20 dark:text-white/25" aria-hidden="true">${day.getDate()}${dot}</span>`);
                continue;
            }

            cells.push(`<button type="button" data-day="${dayIso}" aria-pressed="${isSelected ? 'true' : 'false'}" aria-label="${name}${note}"
                class="relative flex h-11 items-center justify-center rounded-md border text-sm font-bold transition
                ${isSelected
                    ? 'border-black bg-marker text-black dark:border-marker'
                    : 'border-ink/15 hover:border-black dark:border-white/15 dark:hover:border-marker'}
                ${isToday && !isSelected ? 'underline decoration-2 underline-offset-4' : ''}">${day.getDate()}${dot}</button>`);
        }

        grid.innerHTML = cells.join('');
        chosen.textContent = selected ? `Giorno scelto: ${dayFormat.format(selected)}` : 'Scegli un giorno nel calendario.';

        // Keyboard: Tab reaches the selected day (or the first one); arrows move.
        const buttons = [...grid.querySelectorAll('button')];
        const current = buttons.find((b) => b.getAttribute('aria-pressed') === 'true') ?? buttons[0];
        buttons.forEach((b) => (b.tabIndex = b === current ? 0 : -1));
    }

    grid.addEventListener('click', (event) => {
        const button = event.target.closest('[data-day]');
        if (button) select(parse(button.dataset.day));
    });

    grid.addEventListener('keydown', (event) => {
        const button = event.target.closest('[data-day]');
        const step = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[event.key];
        if (!button || !step) return;
        event.preventDefault();
        const day = parse(button.dataset.day);
        for (let i = 0; i < 60; i++) {
            day.setDate(day.getDate() + (Math.abs(step) === 7 ? step : Math.sign(step)));
            if (day < min || day > max) return;
            if (canPick(day)) return select(new Date(day), true);
        }
    });

    prev.addEventListener('click', () => {
        shown = new Date(shown.getFullYear(), shown.getMonth() - 1, 1);
        render();
    });
    next.addEventListener('click', () => {
        shown = new Date(shown.getFullYear(), shown.getMonth() + 1, 1);
        render();
    });

    // Another class: keep the day if it is one of its lesson days, otherwise
    // move to its first lesson day.
    classSelect?.addEventListener('change', () => {
        select(selected && canPick(selected) ? selected : firstPickable());
    });

    select(selected && canPick(selected) ? selected : firstPickable());
}
