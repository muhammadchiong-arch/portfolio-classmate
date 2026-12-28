// Demo buttons on the style guide page.
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-demo-toast]');
    if (!button) return;
    const kinds = {
        plain: { text: 'Profile saved' },
        undo: { text: 'Project hidden', undo: () => document.dispatchEvent(new CustomEvent('toast', { detail: { text: 'Project shown again' } })) },
        error: { text: 'The project could not be saved', tone: 'error' },
    };
    document.dispatchEvent(new CustomEvent('toast', { detail: kinds[button.dataset.demoToast] }));
});

document.querySelector('[data-demo-motion]')?.addEventListener('click', () => {
    for (const item of document.querySelectorAll('[data-enter]')) {
        for (const animation of item.getAnimations()) { animation.cancel(); animation.play(); }
    }
});
