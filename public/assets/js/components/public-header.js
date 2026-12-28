// Marks the link of the section being read.
for (const header of document.querySelectorAll('[data-public-header]')) {
    const links = new Map();
    for (const link of header.querySelectorAll('.public-header__link[href*="#"]')) {
        const section = document.getElementById(decodeURIComponent(link.hash.slice(1)));
        if (section) links.set(section, link);
    }
    if (!links.size) continue;

    const observer = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            for (const [section, link] of links) {
                if (section === entry.target) link.setAttribute('aria-current', 'true');
                else link.removeAttribute('aria-current');
            }
        }
    }, { rootMargin: '-30% 0px -65% 0px' });
    links.forEach((link, section) => observer.observe(section));
}
