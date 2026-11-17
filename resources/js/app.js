import '../css/portfolio-theme.css';

const menuToggle = document.querySelector('#menuToggle');
const navMenu = document.querySelector('#navMenu');

function closeMenu() {
    navMenu?.classList.remove('open');
    menuToggle?.setAttribute('aria-expanded', 'false');
}

menuToggle?.setAttribute('aria-controls', 'navMenu');
menuToggle?.setAttribute('aria-expanded', 'false');
menuToggle?.addEventListener('click', () => {
    const open = navMenu.classList.toggle('open');
    menuToggle.setAttribute('aria-expanded', String(open));
});

document.querySelectorAll('.nav-link').forEach(link => {
    link.addEventListener('click', closeMenu);
});
document.addEventListener('keydown', event => {
    if (event.key === 'Escape') closeMenu();
});

const filters = document.querySelectorAll('.filter-btn');
filters.forEach(button => {
    button.setAttribute('aria-pressed', String(button.classList.contains('active')));
    button.addEventListener('click', () => {
        filters.forEach(filter => {
            const active = filter === button;
            filter.classList.toggle('active', active);
            filter.setAttribute('aria-pressed', String(active));
        });
        document.querySelectorAll('.project-card').forEach(card => {
            card.hidden = button.dataset.filter !== 'all'
                && card.dataset.category !== button.dataset.filter;
        });
    });
});

if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (!entry.isIntersecting) return;
            document.querySelectorAll('.nav-link').forEach(link => {
                const active = link.getAttribute('href') === `#${entry.target.id}`;
                link.classList.toggle('active', active);
                if (active) link.setAttribute('aria-current', 'location');
                else link.removeAttribute('aria-current');
            });
        });
    }, { rootMargin: '-15% 0px -55% 0px' });
    document.querySelectorAll('main section[id]').forEach(section => observer.observe(section));
}

const year = document.querySelector('#currentYear');
if (year) year.textContent = new Date().getFullYear();
//
