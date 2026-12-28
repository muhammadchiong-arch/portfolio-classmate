// Marks an unread message as read once it has been opened. The button does the same without JavaScript.
const form = document.querySelector('form[data-opened]');

if (form) {
    const data = new FormData(form);
    data.set('opened', '1');
    fetch(form.getAttribute('action'), { method: 'POST', body: data }).then((response) => {
        if (response.status !== 204) return; // The button stays, so nothing is lost.
        document.querySelector('[data-message-tag]').replaceChildren();
        const label = form.querySelector('button span');
        label.textContent = 'Mark as unread';
        form.querySelector('[name="action"]').value = 'unread';
        const use = form.querySelector('use');
        use.setAttribute('href', use.getAttribute('href').replace(/#.*/, '#envelope-simple'));
        for (const count of document.querySelectorAll('.sidebar__count')) {
            const left = parseInt(count.firstChild.data, 10) - 1;
            if (left > 0) count.firstChild.data = String(left);
            else count.remove();
        }
    }).catch(() => {});
}
