// Opens and closes native <dialog> elements. The browser traps focus,
// handles Escape, and returns focus to the button that opened the dialog.
document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-dialog-open]');
    if (opener) {
        document.getElementById(opener.dataset.dialogOpen)?.showModal();
        return;
    }
    if (event.target.closest('[data-dialog-close]')) {
        event.target.closest('dialog')?.close();
    }
});
