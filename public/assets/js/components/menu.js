// Dropdown menus: arrow keys, Home, End, first letter, Escape and Tab all work.
for (const menu of document.querySelectorAll('[data-menu]')) {
    const button = menu.querySelector('[data-menu-button]');
    const list = menu.querySelector('.menu__list');
    const items = [...list.querySelectorAll('.menu__item')];

    button.setAttribute('aria-haspopup', 'menu');
    button.setAttribute('aria-expanded', 'false');
    list.setAttribute('role', 'menu');
    for (const item of items) {
        item.setAttribute('role', 'menuitem');
        item.tabIndex = -1;
    }

    const isOpen = () => menu.classList.contains('is-open');
    const close = (returnFocus = false) => {
        menu.classList.remove('is-open');
        button.setAttribute('aria-expanded', 'false');
        if (returnFocus) button.focus();
    };
    const open = (index = 0) => {
        if (button.getAttribute('aria-disabled') === 'true') return;
        menu.classList.add('is-open');
        // Turn towards the side with room. Sizes can only be measured once it is open.
        const edge = button.getBoundingClientRect();
        const below = window.innerHeight - edge.bottom;
        menu.classList.toggle('is-above', below < list.offsetHeight + 16 && edge.top > below);
        const startsLeft = menu.dataset.align !== 'end';
        const flip = startsLeft
            ? edge.left + list.offsetWidth > document.documentElement.clientWidth - 8
            : edge.right - list.offsetWidth < 8;
        menu.classList.toggle('menu--start', startsLeft !== flip);
        menu.classList.toggle('menu--end', startsLeft === flip);
        button.setAttribute('aria-expanded', 'true');
        items.at(index)?.focus();
    };

    button.addEventListener('click', () => (isOpen() ? close() : open()));
    button.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown') { event.preventDefault(); open(0); }
        if (event.key === 'ArrowUp') { event.preventDefault(); open(-1); }
    });

    list.addEventListener('keydown', (event) => {
        const now = items.indexOf(document.activeElement);
        const moves = { ArrowDown: now + 1, ArrowUp: now - 1, Home: 0, End: items.length - 1 };
        if (event.key in moves) {
            event.preventDefault();
            items[(moves[event.key] + items.length) % items.length].focus();
        } else if (event.key === 'Escape') {
            event.stopPropagation();
            event.preventDefault();
            close(true);
        } else if (event.key === 'Tab') {
            close();
        } else if (event.key.length === 1 && /\S/.test(event.key)) {
            const letter = event.key.toLowerCase();
            const order = [...items.slice(now + 1), ...items.slice(0, now + 1)];
            order.find((item) => item.textContent.trim().toLowerCase().startsWith(letter))?.focus();
        }
    });

    list.addEventListener('click', (event) => {
        const item = event.target.closest('.menu__item');
        if (!item) return;
        if (item.getAttribute('aria-disabled') === 'true') {
            event.preventDefault();
            event.stopPropagation();
            return;
        }
        close(true);
    });

    document.addEventListener('pointerdown', (event) => {
        if (isOpen() && !menu.contains(event.target)) close();
    });
}
