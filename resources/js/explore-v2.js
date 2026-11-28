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
