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
