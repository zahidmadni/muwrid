const contents = document.querySelector('.mawrid-terms-contents');
const links = [...contents.querySelectorAll('nav a')];
const stacked = window.matchMedia('(max-width: 1000px)');

// The list is always open beside the text, and collapsed above it on small screens.
const fit = () => { contents.open = !stacked.matches; };
fit();
stacked.addEventListener('change', fit);
contents.querySelector('summary').addEventListener('click', (event) => {
    if (!stacked.matches) event.preventDefault();
});
contents.querySelector('nav').addEventListener('click', (event) => {
    if (stacked.matches && event.target.closest('a')) contents.open = false;
});

const observer = new IntersectionObserver((entries) => {
    const current = entries.find((entry) => entry.isIntersecting);
    if (!current) return;
    links.forEach((link) => {
        if (link.hash === `#${current.target.id}`) {
            link.setAttribute('aria-current', 'true');
        } else {
            link.removeAttribute('aria-current');
        }
    });
}, { rootMargin: '-20% 0px -70% 0px' });
document.querySelectorAll('.mawrid-terms-body section').forEach((section) => observer.observe(section));
