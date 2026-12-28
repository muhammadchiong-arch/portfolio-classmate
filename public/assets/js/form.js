// Shared behavior of forms marked data-form.
const spinner = document.querySelector('template[data-spinner]');
const dirty = new Set();

// After a mistake, start at the summary so that screen readers announce it.
document.querySelector('[data-error-summary]')?.focus();

for (const form of document.querySelectorAll('[data-form]')) {
    const warn = form.hasAttribute('data-warn-unsaved');
    if (form.hasAttribute('data-dirty')) dirty.add(form);

    form.addEventListener('input', () => { if (warn) dirty.add(form); });

    form.addEventListener('submit', (event) => {
        const button = form.querySelector('button[type="submit"]');
        if (button.getAttribute('aria-busy') === 'true') {
            event.preventDefault(); // A double click must not send twice.
            return;
        }
        dirty.delete(form);
        button.setAttribute('aria-busy', 'true');
        button.setAttribute('aria-disabled', 'true');
        const icon = spinner.content.cloneNode(true).firstElementChild;
        icon.dataset.added = '';
        button.prepend(icon);
        setTimeout(() => rest(form), 15000);
    });
}

function rest(form) {
    const button = form.querySelector('button[type="submit"]');
    button.removeAttribute('aria-busy');
    button.removeAttribute('aria-disabled');
    button.querySelector('[data-added]')?.remove();
}

// The browser's Back button can bring back a page with a busy button.
window.addEventListener('pageshow', () => document.querySelectorAll('[data-form]').forEach(rest));

// Browsers show their own wording here. Other sites and scripts cannot change it.
window.addEventListener('beforeunload', (event) => {
    if (dirty.size) event.preventDefault();
});
