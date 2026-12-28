// Fades in sections marked data-reveal the first time they are scrolled into view.
const items = [...document.querySelectorAll('[data-reveal]')].slice(0, 3);

if (items.length && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            if (entry.isIntersecting) {
                entry.target.classList.remove('is-waiting');
                observer.unobserve(entry.target);
            }
        }
    }, { rootMargin: '0px 0px -10% 0px' });

    for (const item of items) {
        // Only hide what the visitor cannot see yet, so nothing flickers.
        if (item.getBoundingClientRect().top > window.innerHeight) {
            item.classList.add('is-waiting');
            observer.observe(item);
        }
    }
}
