// Turns a list of links into tabs. Left, Right, Home and End move between them.
for (const tabs of document.querySelectorAll('[data-tabs]')) {
    const list = tabs.querySelector('.tabs__list');
    const all = [...list.querySelectorAll('.tabs__tab')];
    const usable = all.filter((tab) => tab.getAttribute('aria-disabled') !== 'true');
    const panelOf = (tab) => document.getElementById(tab.id.replace(/-tab$/, ''));

    list.setAttribute('role', 'tablist');
    for (const tab of all) {
        const panel = panelOf(tab);
        tab.setAttribute('role', 'tab');
        tab.setAttribute('aria-controls', panel.id);
        panel.setAttribute('role', 'tabpanel');
        panel.setAttribute('aria-labelledby', tab.id);
    }

    const select = (chosen, focus = false) => {
        for (const tab of all) {
            const on = tab === chosen;
            tab.setAttribute('aria-selected', String(on));
            tab.tabIndex = on ? 0 : -1;
            panelOf(tab).hidden = !on;
        }
        if (focus) chosen.focus();
        chosen.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    };

    list.addEventListener('click', (event) => {
        const tab = event.target.closest('.tabs__tab');
        if (!tab) return;
        event.preventDefault();
        if (usable.includes(tab)) select(tab, true);
    });
    list.addEventListener('keydown', (event) => {
        const now = usable.indexOf(document.activeElement);
        const moves = { ArrowRight: now + 1, ArrowLeft: now - 1, Home: 0, End: usable.length - 1 };
        if (event.key in moves) {
            event.preventDefault();
            select(usable[(moves[event.key] + usable.length) % usable.length], true);
        } else if (event.key === ' ') {
            event.preventDefault();
            document.activeElement.click();
        }
    });

    // A browser cannot point at an empty required field on a hidden tab, so show its tab first.
    tabs.addEventListener('invalid', (event) => {
        const panel = event.target.closest('.tabs__panel');
        const first = tabs.querySelector('.tabs__panel :invalid');
        if (panel?.hidden && first === event.target) select(all.find((tab) => panelOf(tab) === panel));
    }, true);

    // Start on the tab named in the address, or the first with an error, or the first.
    const start = usable.find((tab) => `#${panelOf(tab).id}` === location.hash)
        ?? usable.find((tab) => tab.querySelector('.tabs__errors'))
        ?? usable[0];
    for (const tab of all) {
        const on = tab === start;
        tab.setAttribute('aria-selected', String(on));
        tab.tabIndex = on ? 0 : -1;
        panelOf(tab).hidden = !on;
    }
}
