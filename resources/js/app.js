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
 * Checkbox selections.
 * - data-selected-count="field[]" shows how many checkboxes named "field[]" are checked.
 * - data-requires-selection="field[]" is disabled while none of them are checked.
 * A disabled checkbox or radio is also unchecked.
 */
const checkedCount = (name) => document.querySelectorAll(`input[name="${name}"]:checked`).length;

const refreshSelections = () => {
    document.querySelectorAll('[data-selected-count]').forEach((element) => {
        element.textContent = checkedCount(element.dataset.selectedCount);
    });

    document.querySelectorAll('[data-requires-selection]').forEach((element) => {
        element.disabled = checkedCount(element.dataset.requiresSelection) === 0;

        if (element.disabled && 'checked' in element) {
            element.checked = false;
        }
    });
};

document.addEventListener('change', refreshSelections);
refreshSelections();

// A Livewire re-render (e.g. a data grid changing page) can add or remove checkboxes.
const watchLivewireRenders = () => window.Livewire.hook('morphed', refreshSelections);

if (window.Livewire) {
    watchLivewireRenders();
} else {
    document.addEventListener('livewire:init', watchLivewireRenders);
}
