import './explore-bino.js';

const shell = document.querySelector('.es-v2');
const drawerTrigger = shell?.querySelector('[data-es-drawer-trigger]');

const adminUpload = shell?.querySelector('[data-admin-upload]');
if (adminUpload) {
    const input = adminUpload.querySelector('input[type="file"]');
    const preview = adminUpload.querySelector('img.es-admin-upload-preview');
    let previewUrl;

    input.addEventListener('change', () => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        const photo = input.files[0];
        const canPreview = photo && ['image/jpeg', 'image/png', 'image/webp'].includes(photo.type);
        previewUrl = canPreview ? URL.createObjectURL(photo) : null;
        preview.hidden = !previewUrl;
        if (previewUrl) preview.src = previewUrl;
        else preview.removeAttribute('src');
    });
}

shell?.querySelectorAll('[data-admin-confirm]').forEach((confirmation) => {
    const opener = confirmation.querySelector('[data-admin-confirm-open]');
    const dialog = confirmation.querySelector('dialog');
    if (!dialog?.showModal) return;

    const fallback = confirmation.querySelector('[data-admin-confirm-fallback]');
    dialog.querySelector('[method="dialog"]').before(fallback.querySelector('[data-admin-confirm-form]'));
    fallback.hidden = true;
    opener.hidden = false;
    opener.addEventListener('click', () => dialog.showModal());
    dialog.addEventListener('close', () => opener.focus());
});

const reportPrint = shell?.querySelector('[data-admin-print]');
if (reportPrint) {
    reportPrint.hidden = false;
    reportPrint.addEventListener('click', () => window.print());
}

const adminProfile = shell?.querySelector('[data-admin-profile]');
if (adminProfile) {
    document.addEventListener('click', (event) => {
        if (!adminProfile.contains(event.target)) adminProfile.open = false;
    });
    adminProfile.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && adminProfile.open) {
            adminProfile.open = false;
            adminProfile.querySelector('summary').focus();
        }
    });
}

if (shell?.querySelector('.es-bino-composer') && window.visualViewport) {
    const viewport = window.visualViewport;
    const updateComposerLayout = () => {
        const viewportObscured = viewport.height + 80 < document.documentElement.clientHeight;
        shell.toggleAttribute('data-es-bino-in-flow', viewport.scale !== 1 || viewportObscured);
    };

    viewport.addEventListener('resize', updateComposerLayout);
    updateComposerLayout();
}

if (drawerTrigger) {
    const drawer = document.getElementById(drawerTrigger.getAttribute('aria-controls'));
    const dock = shell.querySelector('[data-es-drawer-dock]');
    const menu = dock?.querySelector('[data-es-drawer-content]');
    const body = drawer?.querySelector('[data-es-drawer-body]');
    const close = drawer?.querySelector('[data-es-drawer-close]');

    if (drawer?.showModal && menu && body && close) {
        // Keep this breakpoint aligned with the workspace grid and public navigation.
        const desktop = window.matchMedia('(min-width: 64rem)');
        const adminSidebar = shell.querySelector('#es-admin-sidebar');
        const publicDrawer = drawer.classList.contains('es-public-drawer');
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        let drawerAnimation;
        let closing = false;

        const canSlide = () => publicDrawer && !reducedMotion.matches && typeof drawer.animate === 'function';
        const dismiss = () => {
            if (!drawer.open || closing) return;
            if (!canSlide()) {
                drawer.close();
                return;
            }

            const position = getComputedStyle(drawer).transform;
            drawerAnimation?.cancel();
            closing = true;
            drawerAnimation = drawer.animate([{ transform: position }, { transform: 'translateY(-100%)' }], {
                duration: 180, easing: 'ease-in', fill: 'forwards',
            });
            drawerAnimation.onfinish = () => drawer.close();
        };

        const updateSidebarButton = () => {
            if (!adminSidebar) return;

            const open = desktop.matches && !shell.hasAttribute('data-admin-sidebar-collapsed');
            drawerTrigger.setAttribute('aria-expanded', String(open || drawer.open));
            drawerTrigger.setAttribute('aria-controls', desktop.matches ? adminSidebar.id : drawer.id);
            if (desktop.matches) drawerTrigger.removeAttribute('aria-haspopup');
            else drawerTrigger.setAttribute('aria-haspopup', 'dialog');
            drawerTrigger.setAttribute('aria-label', desktop.matches
                ? (open ? 'Sembunyikan sidebar' : 'Tampilkan sidebar')
                : 'Buka menu');
        };
        shell.setAttribute('data-es-drawer-ready', '');
        drawerTrigger.hidden = false;
        updateSidebarButton();

        drawerTrigger.addEventListener('click', () => {
            if (desktop.matches) {
                if (adminSidebar) {
                    shell.toggleAttribute('data-admin-sidebar-collapsed');
                    updateSidebarButton();
                }
                return;
            }
            if (drawer.open) return;

            body.append(menu);
            drawer.showModal();
            drawerTrigger.setAttribute('aria-expanded', 'true');
            document.documentElement.classList.add('es-drawer-open');
            if (publicDrawer) drawer.scrollTop = 0;
            close.focus({ preventScroll: publicDrawer });
            if (canSlide()) {
                drawerAnimation = drawer.animate([{ transform: 'translateY(-100%)' }, { transform: 'translateY(0)' }], {
                    duration: 220, easing: 'ease-out',
                });
            }
        });

        close.addEventListener('click', dismiss);
        drawer.addEventListener('click', (event) => {
            if (event.target !== drawer) return;
            if (publicDrawer && event.clientY < drawer.getBoundingClientRect().bottom) return;
            dismiss();
        });

        if (publicDrawer) {
            drawer.addEventListener('cancel', (event) => {
                event.preventDefault();
                dismiss();
            });
        }
        if (publicDrawer || shell.classList.contains('es-v2--mitra')) {
            drawer.addEventListener('keydown', (event) => {
                if (event.key !== 'Tab') return;
                const stops = [...drawer.querySelectorAll('a[href], button:not([disabled]), details > summary')]
                    .filter((element) => element.getClientRects().length
                        && (element.matches('summary') || !element.closest('details:not([open])')));
                const first = stops[0];
                const last = stops.at(-1);
                if (event.shiftKey ? document.activeElement === first : document.activeElement === last) {
                    event.preventDefault();
                    (event.shiftKey ? last : first)?.focus();
                }
            });
        }

        drawer.addEventListener('close', () => {
            drawerAnimation?.cancel();
            drawerAnimation = undefined;
            closing = false;
            dock.append(menu);
            drawerTrigger.setAttribute('aria-expanded', 'false');
            document.documentElement.classList.remove('es-drawer-open');
            updateSidebarButton();
            const focusTarget = desktop.matches && !adminSidebar ? menu.querySelector('a[href]') : drawerTrigger;
            focusTarget?.focus({ preventScroll: publicDrawer });
        });

        desktop.addEventListener('change', () => {
            if (desktop.matches && drawer.open) drawer.close();
            updateSidebarButton();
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

shell?.querySelectorAll('[data-es-auth-form]').forEach((form) => {
    const button = form.querySelector('[data-es-auth-submit]');
    const label = button.querySelector('[data-es-submit-label]');
    const idleLabel = label.textContent;

    form.addEventListener('submit', (event) => {
        if (form.getAttribute('aria-busy') === 'true') {
            event.preventDefault();
            return;
        }

        form.setAttribute('aria-busy', 'true');
        button.disabled = true;
        label.textContent = button.dataset.loadingLabel;
    });

    window.addEventListener('pageshow', () => {
        if (form.getAttribute('aria-busy') !== 'true') return;

        form.removeAttribute('aria-busy');
        button.disabled = false;
        label.textContent = idleLabel;
    });
});

const resendTimer = shell?.querySelector('[data-es-resend-timer]');
if (resendTimer) {
    const button = resendTimer.parentElement.querySelector('[data-es-resend]');
    const seconds = resendTimer.querySelector('span');
    const deadline = performance.now() + Number(resendTimer.dataset.esResendTimer) * 1000;

    const update = () => {
        const remaining = Math.ceil((deadline - performance.now()) / 1000);
        if (remaining <= 0) {
            button.disabled = false;
            resendTimer.hidden = true;
            return;
        }

        seconds.textContent = remaining;
        window.setTimeout(update, 1000);
    };

    update();
}

const otpControl = shell?.querySelector('[data-es-otp]');
if (otpControl) {
    const input = otpControl.querySelector('input');
    const slotGroup = otpControl.querySelector('.es-auth-otp__slots');
    const slots = [...slotGroup.children];
    const digits = (value) => value.replace(/[^0-9]/g, '').slice(0, slots.length);

    const render = () => {
        const code = digits(input.value);
        if (input.value !== code) input.value = code;

        const position = Math.min(input.selectionStart ?? code.length, slots.length - 1);
        slots.forEach((slot, index) => {
            slot.textContent = code[index] ?? '';
            slot.toggleAttribute('data-active', index === position);
        });
    };

    input.addEventListener('paste', (event) => {
        const text = event.clipboardData?.getData('text');
        if (text == null) return;

        event.preventDefault();
        const code = digits(text);
        if (code.length === slots.length) {
            input.value = code;
        } else if (code !== '') {
            const cursor = input.selectionStart;
            input.value = digits(input.value.slice(0, cursor) + code + input.value.slice(input.selectionEnd));
            input.setSelectionRange(cursor + code.length, cursor + code.length);
        }
        render();
    });

    ['input', 'change', 'focus', 'click', 'keyup', 'select'].forEach((event) => input.addEventListener(event, render));
    window.addEventListener('pageshow', render);
    otpControl.setAttribute('data-es-otp-ready', '');
    slotGroup.hidden = false;
    render();
}

shell?.querySelectorAll('[data-es-gallery]').forEach((gallery) => {
    const controls = gallery.querySelector('[data-es-gallery-controls]');
    if (!controls) return;

    const slides = Array.from(gallery.querySelectorAll('[data-es-gallery-slide]'));
    const markers = controls.querySelectorAll('[data-es-gallery-marker]');
    const status = controls.querySelector('[data-es-gallery-status]');
    const counter = controls.querySelector('[data-es-gallery-counter]');
    let current = 0;

    const show = (position) => {
        slides[current].hidden = true;
        markers[current]?.classList.remove('is-current');
        current = (position + slides.length) % slides.length;
        slides[current].hidden = false;
        markers[current]?.classList.add('is-current');
        status.textContent = `Foto ${current + 1} dari ${slides.length}`;
        if (counter) counter.textContent = `${current + 1} / ${slides.length} Foto`;
    };

    slides.slice(1).forEach((slide) => { slide.hidden = true; });
    controls.querySelector('[data-es-gallery-prev]').addEventListener('click', () => show(current - 1));
    controls.querySelector('[data-es-gallery-next]').addEventListener('click', () => show(current + 1));
    controls.hidden = false;
});

const detailDock = shell?.querySelector('[data-es-detail-dock]');
const detailActions = shell?.querySelector('#aksi-detail');

if (detailDock && detailActions) {
    const dockableViewport = window.matchMedia('(width < 48rem) and (height >= 25rem)');
    const scrollport = shell.querySelector('[data-es-detail-scrollport]');
    const skipLink = shell.querySelector('[data-es-detail-skip]');
    const actionStart = document.createComment('Detail actions');
    detailActions.before(actionStart);

    const updateDetailDock = () => {
        const docked = dockableViewport.matches;
        const previousFocus = document.activeElement;
        const restoreFocus = detailActions.contains(previousFocus) || previousFocus === skipLink;
        const scrollTop = shell.classList.contains('es-detail-docked') ? scrollport.scrollTop : window.scrollY;

        if (docked) detailDock.append(detailActions);
        else actionStart.after(detailActions);

        detailDock.hidden = skipLink.hidden = !docked;
        shell.classList.toggle('es-detail-docked', docked);
        if (docked) scrollport.tabIndex = 0;
        else scrollport.removeAttribute('tabindex');
        if (docked) scrollport.scrollTo({ top: scrollTop, behavior: 'instant' });
        else window.scrollTo({ top: scrollTop, behavior: 'instant' });
        if (restoreFocus) (previousFocus === skipLink && !docked ? detailActions : previousFocus).focus({ preventScroll: true });
    };

    dockableViewport.addEventListener('change', updateDetailDock);
    updateDetailDock();
}
