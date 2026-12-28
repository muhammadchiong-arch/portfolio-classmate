// Short confirmations. They stay 10 seconds, and longer while the pointer or focus is on them.
const area = document.querySelector('[data-toasts]');

function leave(toast) {
    if (toast.classList.contains('is-leaving')) return;
    toast.classList.add('is-leaving');
    setTimeout(() => toast.remove(), 240);
}

function start(toast) {
    toast.append(area.querySelector('[data-toast-close]').content.cloneNode(true));
    toast.querySelector('[data-dismiss]').addEventListener('click', () => leave(toast));

    let timer;
    const wait = () => { clearTimeout(timer); timer = setTimeout(() => leave(toast), 10000); };
    const hold = () => clearTimeout(timer);
    toast.addEventListener('pointerenter', hold);
    toast.addEventListener('pointerleave', wait);
    toast.addEventListener('focusin', hold);
    toast.addEventListener('focusout', wait);
    wait();
}

if (area) {
    area.querySelectorAll('[data-toast]').forEach(start);

    document.addEventListener('toast', (event) => {
        const { text, tone, undo } = event.detail;
        const toast = area.querySelector('[data-toast-template]').content.firstElementChild.cloneNode(true);
        toast.querySelector('p').textContent = text;
        toast.querySelector(tone === 'error' ? '[data-ok]' : '[data-error]').remove();
        const button = toast.querySelector('[data-undo]');
        if (undo) button.addEventListener('click', () => { undo(); leave(toast); });
        else button.remove();
        // Two at most, so messages never pile up over the page.
        [...area.querySelectorAll('[data-toast]:not(.is-leaving)')].slice(0, -1).forEach(leave);
        area.append(toast);
        start(toast);
    });
}
