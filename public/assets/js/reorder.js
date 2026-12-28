// Dragging rows by their handle. The Move up and Move down buttons do the same without a mouse.
for (const list of document.querySelectorAll('[data-reorder]')) {
    const form = document.getElementById(list.dataset.reorder);
    const icon = document.querySelector('template[data-drag-icon]');
    const order = () => [...list.children].map((row) => row.dataset.id).join(',');
    if (list.children.length < 2) continue;

    for (const row of list.children) {
        const handle = document.createElement('span');
        handle.className = 'drag-handle';
        handle.setAttribute('aria-hidden', 'true');
        handle.append(icon.content.cloneNode(true));
        row.prepend(handle);

        handle.addEventListener('pointerdown', (event) => {
            if (event.button !== 0) return;
            event.preventDefault();
            const before = [...list.children];
            const start = order();
            // The list holds the pointer. The handle cannot: it moves in the page, and the browser would let go.
            list.setPointerCapture(event.pointerId);
            row.classList.add('is-dragged');

            const move = ({ clientY }) => {
                const next = [...list.children].find((other) => {
                    const box = other.getBoundingClientRect();
                    return other !== row && clientY < box.top + box.height / 2;
                });
                if (next !== row.nextElementSibling) list.insertBefore(row, next ?? null);
            };
            const stop = (cancelled) => {
                list.removeEventListener('pointermove', move);
                list.removeEventListener('pointerup', drop);
                list.removeEventListener('pointercancel', cancel);
                document.removeEventListener('keydown', escape);
                row.classList.remove('is-dragged');
                if (cancelled) {
                    list.append(...before);
                } else if (order() !== start) {
                    form.elements.order.value = order();
                    form.requestSubmit();
                }
            };
            const drop = () => stop(false);
            const cancel = () => stop(true);
            const escape = ({ key }) => { if (key === 'Escape') stop(true); };
            list.addEventListener('pointermove', move);
            list.addEventListener('pointerup', drop);
            list.addEventListener('pointercancel', cancel);
            document.addEventListener('keydown', escape);
        });
    }
}
