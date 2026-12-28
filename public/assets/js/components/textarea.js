// Live character counter. It counts the way the server does, so an emoji is one character.
const format = new Intl.NumberFormat('en');

for (const area of document.querySelectorAll('textarea[data-max]')) {
    const count = document.getElementById(`${area.id}-count`);
    const status = area.closest('.field').querySelector('[data-count-status]');
    const max = Number(area.dataset.max);
    let timer;

    area.addEventListener('input', () => {
        const used = [...area.value].length;
        const over = used > max;
        count.classList.toggle('is-over', over);
        count.querySelector('[data-count]').textContent = over
            ? `${format.format(used - max)} characters too long`
            : `${format.format(used)} of ${format.format(max)} characters`;

        // Screen readers hear the count only near the limit, after a pause in typing.
        clearTimeout(timer);
        timer = setTimeout(() => {
            status.textContent = used > max * 0.9 ? count.textContent.trim() : '';
        }, 800);
    });
}
