// Shared behavior of forms marked data-form.
const spinner = document.querySelector('template[data-spinner]');
const dirty = new Set();

// A form can hold other buttons too, such as those of the gallery.
const mainButton = (form) => form.querySelector('[data-main-submit]') ?? form.querySelector('button[type="submit"]');

// After a mistake or a sent message, start there so that screen readers announce it.
const start = document.querySelector('[data-error-summary], [data-focus]');
if (start) {
    start.focus();
    // With a #part in the address, the browser goes there while loading and drops the focus. Take it back once.
    window.addEventListener('load', () => setTimeout(() => {
        if (document.activeElement === document.body) start.focus();
    }), { once: true });
}

for (const form of document.querySelectorAll('[data-form]')) {
    const warn = form.hasAttribute('data-warn-unsaved');
    if (form.hasAttribute('data-dirty')) dirty.add(form);

    // Fields of another form can sit inside this one, such as the gallery. They do not count.
    form.addEventListener('input', (event) => { if (warn && event.target.form === form) dirty.add(form); });

    form.addEventListener('submit', (event) => {
        const button = mainButton(form);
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
    const button = mainButton(form);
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
