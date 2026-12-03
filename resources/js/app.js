/**
 * Modals (see resources/views/components/modal.blade.php).
 * - data-modal-open="dialog-id" opens that dialog as a blocking, centered popup.
 * - data-modal-close inside a dialog closes it.
 * Clicking the dimmed background, the X, or pressing Esc closes it.
 *
 * The dialog has no padding of its own, so a click whose target is the dialog itself landed on the
 * background. It only counts if the press also started there, so dragging out of a field doesn't close it.
 */
let pressedBackdrop = null;

document.addEventListener('pointerdown', (event) => {
    pressedBackdrop = event.target instanceof HTMLDialogElement && event.target.open ? event.target : null;
});

document.addEventListener('click', (event) => {
    if (event.target instanceof HTMLDialogElement && event.target === pressedBackdrop) {
        event.target.close();
        pressedBackdrop = null;

        return;
    }

    const opener = event.target.closest('[data-modal-open]');

    if (opener) {
        const dialog = document.getElementById(opener.dataset.modalOpen);

        if (dialog instanceof HTMLDialogElement) {
            dialog.showModal();
            dialog.querySelector('input, select, textarea')?.focus();
        }

        return;
    }

    const closer = event.target.closest('[data-modal-close]');

    if (closer) {
        closer.closest('dialog')?.close();
    }
});

/**
 * Dropdown menus (see resources/views/components/dropdown.blade.php) close on an outside click or Esc.
 */
const closeDropdowns = (except = null) => {
    document.querySelectorAll('details[data-dropdown][open]').forEach((dropdown) => {
        if (dropdown !== except) {
            dropdown.open = false;
        }
    });
};

document.addEventListener('click', (event) => closeDropdowns(event.target.closest('details[data-dropdown]')));
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        closeDropdowns();
    }
});

/**
 * Searchable select (see resources/views/components/select-search.blade.php).
 * "value" is what x-modelable hands to wire:model: a list of strings when "multiple", otherwise a string.
 * Options come from config.options (a fixed list) or from config.url (a lookup searched on the server).
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('selectSearch', (config) => ({
        value: config.multiple ? config.chosen.map((option) => option.value) : (config.chosen[0]?.value ?? ''),
        labels: Object.fromEntries(config.chosen.map((option) => [option.value, option.label])),
        term: '',
        results: [],
        isOpen: false,
        active: null,
        note: '',
        request: null,

        values() {
            const values = Array.isArray(this.value) ? this.value : [this.value];

            return values.filter((value) => value !== null && value !== undefined && value !== '').map(String);
        },

        get chosen() {
            return this.values().map((value) => ({ value, label: this.labels[value] ?? value }));
        },

        isChosen(value) {
            return this.values().includes(String(value));
        },

        openList() {
            if (!this.isOpen) {
                this.isOpen = true;
                this.search();
            }
        },

        close() {
            this.isOpen = false;
            this.active = null;
            this.request?.abort();
        },

        move(step) {
            if (!this.isOpen) {
                this.openList();

                return;
            }

            const count = this.results.length;

            if (count > 0) {
                this.active = this.active === null ? (step > 0 ? 0 : count - 1) : (this.active + step + count) % count;
            }
        },

        chooseActive(event) {
            if (this.isOpen && this.results[this.active]) {
                event.preventDefault();
                this.choose(this.results[this.active]);
            }
        },

        choose(option) {
            this.labels[option.value] = option.label;

            if (!config.multiple) {
                this.value = option.value;
                this.term = '';
                this.close();

                return;
            }

            this.value = this.isChosen(option.value)
                ? this.values().filter((value) => value !== option.value)
                : [...this.values(), option.value];
        },

        remove(value) {
            this.value = config.multiple ? this.values().filter((chosenValue) => chosenValue !== value) : '';
        },

        removeLast() {
            const values = this.values();

            if (this.term === '' && values.length > 0) {
                this.remove(values[values.length - 1]);
            }
        },

        async search() {
            if (!this.isOpen) {
                return;
            }

            const term = this.term.trim();

            this.request?.abort();

            if (term.length < config.minLength) {
                this.results = [];
                this.active = null;
                this.note = `Type at least ${config.minLength} ${config.minLength === 1 ? 'character' : 'characters'}`;

                return;
            }

            if (config.options) {
                this.results = config.options.filter((option) => option.label.toLowerCase().includes(term.toLowerCase()));
                this.note = this.results.length > 0 ? '' : 'No matches';
                this.active = this.results.length > 0 ? 0 : null;

                return;
            }

            const request = new AbortController();
            this.request = request;
            this.note = 'Searching…';

            try {
                const response = await fetch(`${config.url}?${new URLSearchParams({ search: term })}`, {
                    headers: { Accept: 'application/json' },
                    signal: request.signal,
                });

                if (!response.ok) {
                    throw new Error(`Lookup failed with status ${response.status}`);
                }

                const data = await response.json();
                this.results = data.options;
                this.note = this.results.length === 0 ? 'No matches' : data.more ? 'Keep typing to narrow the list' : '';
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                this.results = [];
                this.note = 'Could not load options';
            }

            this.active = this.results.length > 0 ? 0 : null;
        },
    }));
});

/**
 * Tabs (see resources/views/components/tabs.blade.php), like the Class of X tabs.
 * Tabs that don't fit the row move into the "More" menu, keeping their order; the current tab always stays in
 * the row. Widths are measured, not guessed, and the row is laid out again whenever its width changes.
 */
const layoutTabs = (nav) => {
    const list = nav.querySelector('[data-tabs-list]');
    const more = nav.querySelector('[data-tabs-more]');
    const menu = nav.querySelector('[data-tabs-menu]');
    const tabs = [...list.children].filter((element) => element.matches('.tab'));

    // Start from every tab in the row, then measure.
    tabs.forEach((tab) => {
        tab.hidden = false;
    });
    menu.replaceChildren();
    more.hidden = true;
    more.open = false;

    const gap = parseFloat(getComputedStyle(nav).columnGap) || 0;
    const widths = tabs.map((tab) => tab.getBoundingClientRect().width);
    const listGap = parseFloat(getComputedStyle(list).columnGap) || 0;
    const allWidth = widths.reduce((total, width) => total + width, 0) + listGap * Math.max(0, tabs.length - 1);
    const available = nav.clientWidth;

    if (allWidth <= available) {
        return;
    }

    more.hidden = false;
    const budget = available - more.getBoundingClientRect().width - gap;
    const current = tabs.findIndex((tab) => tab.getAttribute('aria-current') === 'page');
    const kept = new Set();
    let used = 0;

    if (current !== -1) {
        kept.add(current);
        used = widths[current];
    }

    for (let index = 0; index < tabs.length; index++) {
        if (index === current) {
            continue;
        }

        const width = widths[index] + (kept.size > 0 ? listGap : 0);

        if (used + width > budget) {
            break;
        }

        kept.add(index);
        used += width;
    }

    tabs.forEach((tab, index) => {
        if (kept.has(index)) {
            return;
        }

        tab.hidden = true;
        const item = tab.cloneNode(true);
        item.hidden = false;
        item.className = 'tabs-more-item';
        menu.append(item);
    });
};

const tabsObserver = new ResizeObserver((entries) => entries.forEach((entry) => layoutTabs(entry.target)));

document.querySelectorAll('[data-tabs]').forEach((nav) => {
    layoutTabs(nav);
    tabsObserver.observe(nav);
});

// Web fonts can change tab widths after the first layout.
document.fonts?.ready.then(() => document.querySelectorAll('[data-tabs]').forEach(layoutTabs));
