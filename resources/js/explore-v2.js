const shell = document.querySelector('.es-v2');
const drawerTrigger = shell?.querySelector('[data-es-drawer-trigger]');

if (drawerTrigger) {
    const drawer = document.getElementById(drawerTrigger.getAttribute('aria-controls'));
    const dock = shell.querySelector('[data-es-drawer-dock]');
    const menu = dock?.querySelector('[data-es-drawer-content]');
    const body = drawer?.querySelector('[data-es-drawer-body]');
    const close = drawer?.querySelector('[data-es-drawer-close]');

    if (drawer?.showModal && menu && body && close) {
        // Keep this breakpoint aligned with the workspace grid and public navigation.
        const desktop = window.matchMedia('(min-width: 64rem)');
        shell.setAttribute('data-es-drawer-ready', '');
        drawerTrigger.hidden = false;

        drawerTrigger.addEventListener('click', () => {
            if (desktop.matches || drawer.open) return;

            body.append(menu);
            drawer.showModal();
            drawerTrigger.setAttribute('aria-expanded', 'true');
            document.documentElement.classList.add('es-drawer-open');
            close.focus();
        });

        close.addEventListener('click', () => drawer.close());
        drawer.addEventListener('click', (event) => {
            if (event.target === drawer) drawer.close();
        });

        drawer.addEventListener('close', () => {
            dock.append(menu);
            drawerTrigger.setAttribute('aria-expanded', 'false');
            document.documentElement.classList.remove('es-drawer-open');
            const focusTarget = desktop.matches ? menu.querySelector('a[href]') : drawerTrigger;
            focusTarget?.focus();
        });

        desktop.addEventListener('change', () => {
            if (desktop.matches && drawer.open) drawer.close();
        });
    }
}

shell?.querySelectorAll('[data-es-password-toggle]').forEach((toggle) => {
    const input = document.getElementById(toggle.getAttribute('aria-controls'));
    if (!(input instanceof HTMLInputElement) || input.type !== 'password') return;

    toggle.disabled = input.disabled;
    toggle.hidden = false;
    toggle.addEventListener('click', () => {
        const reveal = input.type === 'password';
        input.type = reveal ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(reveal));
    });
});

shell?.querySelectorAll('[data-es-gallery]').forEach((gallery) => {
    const controls = gallery.querySelector('[data-es-gallery-controls]');
    if (!controls) return;

    const slides = Array.from(gallery.querySelectorAll('[data-es-gallery-slide]'));
    const markers = controls.querySelectorAll('[data-es-gallery-marker]');
    const status = controls.querySelector('[data-es-gallery-status]');
    let current = 0;

    const show = (position) => {
        slides[current].hidden = true;
        markers[current]?.classList.remove('is-current');
        current = (position + slides.length) % slides.length;
        slides[current].hidden = false;
        markers[current]?.classList.add('is-current');
        status.textContent = `Foto ${current + 1} dari ${slides.length}`;
    };

    slides.slice(1).forEach((slide) => { slide.hidden = true; });
    controls.querySelector('[data-es-gallery-prev]').addEventListener('click', () => show(current - 1));
    controls.querySelector('[data-es-gallery-next]').addEventListener('click', () => show(current + 1));
    controls.hidden = false;
});
