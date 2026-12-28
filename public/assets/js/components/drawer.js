// Slide-in navigation. The links are copied from the page's own menu,
// so there is one list to maintain and it still works without JavaScript.
for (const button of document.querySelectorAll('[data-drawer-open]')) {
    const source = document.getElementById(button.dataset.drawerOpen);
    if (!source) continue;

    let drawer = null;
    const build = () => {
        drawer = document.createElement('dialog');
        drawer.className = `drawer drawer--${button.dataset.drawerEdge}`;
        drawer.setAttribute('aria-label', 'Menu');

        const head = document.createElement('div');
        head.className = 'drawer__head';
        const close = button.cloneNode(true);
        close.removeAttribute('data-drawer-open');
        close.removeAttribute('aria-expanded');
        close.setAttribute('aria-label', 'Close menu');
        close.title = 'Close menu';
        const use = close.querySelector('use');
        use.setAttribute('href', use.getAttribute('href').replace(/#.*/, '#x'));
        close.addEventListener('click', () => drawer.close());
        head.append(close);

        const nav = source.cloneNode(true);
        nav.removeAttribute('id');
        drawer.append(head, nav);
        drawer.addEventListener('click', (event) => {
            // A click on the dialog itself is a click on the dark area around it.
            if (event.target === drawer || event.target.closest('a[href]')) drawer.close();
        });
        drawer.addEventListener('close', () => button.setAttribute('aria-expanded', 'false'));
        document.body.append(drawer);
    };

    button.setAttribute('aria-expanded', 'false');
    button.setAttribute('aria-haspopup', 'dialog');
    button.addEventListener('click', () => {
        if (!drawer) build();
        drawer.showModal();
        button.setAttribute('aria-expanded', 'true');
    });
}
