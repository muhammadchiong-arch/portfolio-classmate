// Copy buttons. They stay hidden without JavaScript, because the address can be selected by hand.
for (const button of document.querySelectorAll('[data-copy]')) {
    const status = document.getElementById(button.getAttribute('aria-describedby'));
    button.hidden = false;
    button.addEventListener('click', async () => {
        let done = true;
        try {
            await navigator.clipboard.writeText(button.dataset.copy);
        } catch {
            // Browsers offer the clipboard only on https and localhost. This older way works elsewhere.
            const field = document.createElement('textarea');
            field.value = button.dataset.copy;
            field.className = 'sr-only';
            button.after(field);
            field.select();
            done = document.execCommand('copy');
            field.remove();
            button.focus();
        }
        status.textContent = '';
        // A short pause makes screen readers say it again on a second click.
        setTimeout(() => { status.textContent = done ? 'Address copied' : 'Copying did not work. Select the address and copy it.'; }, 50);
    });
}
