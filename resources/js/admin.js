/**
 * Opens and closes confirmation dialogs in the admin area.
 *
 * A button with data-dialog-open="id" opens the <dialog> with that id. Inside a
 * dialog, a button with data-dialog-close closes it, and so does clicking the
 * dimmed backdrop or pressing Escape.
 */
document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-dialog-open]');

    if (opener) {
        document.getElementById(opener.dataset.dialogOpen)?.showModal();

        return;
    }

    const closer = event.target.closest('[data-dialog-close]');

    if (closer) {
        closer.closest('dialog')?.close();

        return;
    }

    if (event.target instanceof HTMLDialogElement && event.target.open) {
        const box = event.target.getBoundingClientRect();
        const isOnBackdrop = event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom;

        if (isOnBackdrop) {
            event.target.close();
        }
    }
});
