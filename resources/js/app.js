/**
 * Modals (see resources/views/components/modal.blade.php).
 * - data-modal-open="dialog-id" opens that dialog as a blocking, centered popup.
 * - data-modal-close inside a dialog closes it.
 * Clicking the dimmed background does not close it; the X (or Esc) does.
 */
document.addEventListener('click', (event) => {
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

            if (config.options) {
                this.results = config.options.filter((option) => option.label.toLowerCase().includes(term.toLowerCase()));
                this.note = this.results.length > 0 ? '' : 'No matches';
                this.active = this.results.length > 0 ? 0 : null;

                return;
            }

            this.request?.abort();

            if (term.length < config.minLength) {
                this.results = [];
                this.active = null;
                this.note = `Type at least ${config.minLength} characters`;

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
