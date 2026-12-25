import './explore-bino.js';

const shell = document.querySelector('.es-v2');
const drawerTrigger = shell?.querySelector('[data-es-drawer-trigger]');

shell?.querySelectorAll('[data-es-promotion-video]').forEach((video) => {
    if (!(video instanceof HTMLVideoElement) || !('IntersectionObserver' in window)) return;

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const soundButton = video.parentElement?.querySelector('[data-es-promotion-sound]');
    let visible = false;
    let manuallyPaused = false;
    let manuallyMuted = false;
    let soundAllowed = false;
    let ended = false;
    let automaticPause = false;
    let automaticPlay = false;
    let automaticMuteChange = false;

    const setMuted = (muted) => {
        automaticMuteChange = true;
        video.muted = muted;
        automaticMuteChange = false;
    };

    const hideSoundButton = () => {
        if (soundButton instanceof HTMLButtonElement) soundButton.hidden = true;
    };

    const showSoundButton = () => {
        if (soundButton instanceof HTMLButtonElement) soundButton.hidden = false;
    };

    const playMutedFallback = () => {
        setMuted(true);
        showSoundButton();
        if (!video.paused) return Promise.resolve();
        return video.play().catch(() => {});
    };

    const playAutomatically = async () => {
        if (!visible || document.hidden || reducedMotion.matches || manuallyPaused) return;
        if (ended) {
            video.currentTime = 0;
            ended = false;
        }
        if (!video.paused) return;

        if (manuallyMuted) {
            await playMutedFallback();
            return;
        }

        automaticPlay = true;
        setMuted(false);

        try {
            await video.play();
            soundAllowed = true;
            hideSoundButton();
        } catch {
            if (!manuallyMuted) await playMutedFallback();
        } finally {
            automaticPlay = false;
        }
    };

    const pauseAutomatically = () => {
        if (video.paused) return;
        automaticPause = true;
        video.pause();
        automaticPause = false;
    };

    video.addEventListener('play', () => {
        ended = false;
        if (!automaticPause && !automaticPlay) manuallyPaused = false;
    });

    video.addEventListener('pause', () => {
        if (!automaticPause) manuallyPaused = !ended;
    });

    video.addEventListener('ended', () => {
        ended = true;
        hideSoundButton();
    });

    video.addEventListener('volumechange', () => {
        if (automaticMuteChange) return;
        if (video.muted || video.volume === 0) {
            manuallyMuted = true;
            hideSoundButton();
        } else {
            manuallyMuted = false;
            soundAllowed = true;
            hideSoundButton();
        }
    });

    const enableSound = () => {
        if (!visible || manuallyPaused || ended || manuallyMuted) return;
        soundAllowed = true;
        setMuted(false);
        hideSoundButton();
        if (video.paused) playAutomatically();
    };

    if (soundButton instanceof HTMLButtonElement) {
        soundButton.addEventListener('click', enableSound);
    }

    let firstInteractionHandled = false;
    const handleFirstInteraction = () => {
        if (firstInteractionHandled) return;
        firstInteractionHandled = true;
        enableSound();
    };
    document.addEventListener('click', handleFirstInteraction, { once: true });
    document.addEventListener('touchend', handleFirstInteraction, { once: true, passive: true });
    document.addEventListener('keydown', handleFirstInteraction, { once: true });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            pauseAutomatically();
        } else {
            playAutomatically();
        }
    });

    reducedMotion.addEventListener?.('change', (event) => {
        if (event.matches) pauseAutomatically();
    });

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            visible = entry.isIntersecting && entry.intersectionRatio >= 0.5;
            if (visible) {
                playAutomatically();
            } else {
                pauseAutomatically();
            }
        });
    }, { threshold: [0, 0.5] });

    observer.observe(video);
});

shell?.querySelectorAll('[data-es-category-carousel]').forEach((carousel) => {
    const track = carousel.querySelector('ul');
    const mobile = window.matchMedia('(width < 48rem)');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let timer;
    let resumeTimer;

    if (!track) return;

    const pause = () => {
        window.clearInterval(timer);
        window.clearTimeout(resumeTimer);
    };

    const resume = () => {
        if (!mobile.matches || reducedMotion.matches || document.hidden
            || track.scrollWidth <= track.clientWidth) return;
        pause();
        resumeTimer = window.setTimeout(() => {
            timer = window.setInterval(() => {
                if (track.scrollLeft + track.clientWidth >= track.scrollWidth - 2) {
                    track.scrollTo({ left: 0, behavior: 'smooth' });
                    return;
                }
                const item = track.querySelector('li');
                track.scrollBy({ left: item?.getBoundingClientRect().width ?? 112, behavior: 'smooth' });
            }, 4200);
        }, 1000);
    };

    ['pointerdown', 'touchstart', 'wheel', 'focusin'].forEach((event) => {
        carousel.addEventListener(event, pause, { passive: true });
    });
    ['pointerup', 'touchend', 'focusout', 'mouseleave'].forEach((event) => {
        carousel.addEventListener(event, resume, { passive: true });
    });
    mobile.addEventListener('change', resume);
    reducedMotion.addEventListener('change', resume);
    document.addEventListener('visibilitychange', resume);
    resume();
});

shell?.querySelectorAll('.es-home-bino').forEach((button) => {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let dragging = false;
    let moved = false;
    let startX = 0;
    let startY = 0;
    let offsetX = 0;
    let offsetY = 0;

    const bounds = () => {
        const rect = button.getBoundingClientRect();
        return {
            left: 8,
            top: 8,
            right: window.innerWidth - rect.width - 8,
            bottom: window.innerHeight - rect.height - 8,
        };
    };

    button.addEventListener('pointerdown', (event) => {
        if (event.button !== undefined && event.pointerType === 'mouse' && event.button !== 0) return;
        dragging = true;
        moved = false;
        startX = event.clientX;
        startY = event.clientY;
        const rect = button.getBoundingClientRect();
        offsetX = rect.left;
        offsetY = rect.top;
        button.setPointerCapture(event.pointerId);
        button.classList.add('is-dragging');
    });

    button.addEventListener('pointermove', (event) => {
        if (!dragging) return;
        const dx = event.clientX - startX;
        const dy = event.clientY - startY;
        if (Math.hypot(dx, dy) > 5) moved = true;
        if (!moved) return;

        const limit = bounds();
        const left = Math.min(limit.right, Math.max(limit.left, offsetX + dx));
        const top = Math.min(limit.bottom, Math.max(limit.top, offsetY + dy));
        button.style.inset = 'auto';
        button.style.left = `${left}px`;
        button.style.top = `${top}px`;
    });

    const finishDrag = (event) => {
        if (!dragging) return;
        dragging = false;
        button.classList.remove('is-dragging');
        if (button.hasPointerCapture(event.pointerId)) button.releasePointerCapture(event.pointerId);
        button.style.transition = reducedMotion.matches ? 'none' : 'left 240ms ease, top 240ms ease';
        button.style.left = '';
        button.style.top = '';
        button.style.inset = '';
        window.setTimeout(() => {
            button.style.transition = '';
        }, reducedMotion.matches ? 0 : 260);
    };

    button.addEventListener('pointerup', finishDrag);
    button.addEventListener('pointercancel', finishDrag);
    button.addEventListener('click', (event) => {
        if (moved) {
            event.preventDefault();
            moved = false;
        }
    });
});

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

const closeAnimatedDialog = (dialog) => {
    if (!(dialog instanceof HTMLDialogElement) || !dialog.open) return;
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    if (reducedMotion.matches || typeof dialog.animate !== 'function') {
        dialog.close();
        return;
    }

    dialog.animate([
        { opacity: 1, transform: 'translateY(0) scale(1)' },
        { opacity: 0, transform: 'translateY(8px) scale(.98)' },
    ], {
        duration: 220,
        easing: 'ease-in',
        fill: 'forwards',
    }).onfinish = () => dialog.close();
};

const adminCalendar = shell?.querySelector('[data-admin-calendar]');
if (adminCalendar) {
    const opener = adminCalendar.querySelector('[data-admin-calendar-open]');
    const popover = adminCalendar.querySelector('[data-admin-calendar-popover]');
    const title = adminCalendar.querySelector('[data-admin-calendar-title]');
    const days = adminCalendar.querySelector('[data-admin-calendar-days]');
    const today = new Date();
    let shown = new Date(today.getFullYear(), today.getMonth(), 1);
    const monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    const closeCalendar = () => {
        if (!popover) return;
        popover.hidden = true;
        opener?.setAttribute('aria-expanded', 'false');
    };

    const renderCalendar = () => {
        if (!title || !days) return;
        title.textContent = `${monthNames[shown.getMonth()]} ${shown.getFullYear()}`;
        const mondayOffset = (shown.getDay() + 6) % 7;
        const daysInMonth = new Date(shown.getFullYear(), shown.getMonth() + 1, 0).getDate();
        days.replaceChildren();
        for (let index = 0; index < mondayOffset; index++) {
            const blank = document.createElement('span');
            blank.className = 'es-admin-calendar__blank';
            days.append(blank);
        }
        for (let day = 1; day <= daysInMonth; day++) {
            const date = document.createElement('span');
            date.textContent = String(day);
            date.className = 'es-admin-calendar__day';
            if (day === today.getDate() && shown.getMonth() === today.getMonth() && shown.getFullYear() === today.getFullYear()) {
                date.classList.add('is-today');
                date.setAttribute('aria-label', `Hari ini, ${day} ${monthNames[shown.getMonth()]}`);
            }
            days.append(date);
        }
    };

    opener?.addEventListener('click', () => {
        if (!popover) return;
        const opening = popover.hidden;
        popover.hidden = !opening;
        opener.setAttribute('aria-expanded', opening ? 'true' : 'false');
        if (opening) renderCalendar();
    });
    adminCalendar.querySelector('[data-admin-calendar-prev]')?.addEventListener('click', () => {
        shown = new Date(shown.getFullYear(), shown.getMonth() - 1, 1);
        renderCalendar();
    });
    adminCalendar.querySelector('[data-admin-calendar-next]')?.addEventListener('click', () => {
        shown = new Date(shown.getFullYear(), shown.getMonth() + 1, 1);
        renderCalendar();
    });
    document.addEventListener('click', (event) => {
        if (event.target instanceof Node && !adminCalendar.contains(event.target)) closeCalendar();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closeCalendar();
    });
    renderCalendar();
}

const adminPromptDialog = shell?.querySelector('[data-admin-prompt-dialog]');
shell?.querySelector('[data-admin-prompt-open]')?.addEventListener('click', () => {
    if (adminPromptDialog instanceof HTMLDialogElement) adminPromptDialog.showModal();
});
adminPromptDialog?.addEventListener('cancel', (event) => {
    event.preventDefault();
    closeAnimatedDialog(adminPromptDialog);
});
adminPromptDialog?.addEventListener('click', (event) => {
    if (event.target === adminPromptDialog) closeAnimatedDialog(adminPromptDialog);
});
shell?.querySelectorAll('[data-admin-prompt-close]').forEach((button) => {
    button.addEventListener('click', () => closeAnimatedDialog(adminPromptDialog));
});

const adminPhotoDialog = shell?.querySelector('[data-admin-photo-dialog]');
shell?.querySelector('[data-admin-photo-open]')?.addEventListener('click', () => {
    if (adminPhotoDialog instanceof HTMLDialogElement) adminPhotoDialog.showModal();
});
adminPhotoDialog?.addEventListener('cancel', (event) => {
    event.preventDefault();
    closeAnimatedDialog(adminPhotoDialog);
});
adminPhotoDialog?.addEventListener('click', (event) => {
    if (event.target === adminPhotoDialog) closeAnimatedDialog(adminPhotoDialog);
});
shell?.querySelectorAll('[data-admin-photo-close]').forEach((button) => {
    button.addEventListener('click', () => closeAnimatedDialog(adminPhotoDialog));
});
shell?.querySelector('[data-admin-photo-input]')?.addEventListener('change', (event) => {
    const input = event.currentTarget;
    const file = input.files?.[0];
    if (!file) return;
    const preview = shell.querySelector('[data-admin-photo-preview]');
    if (!(preview instanceof HTMLImageElement)) return;
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) return;
    preview.src = URL.createObjectURL(file);
    preview.hidden = false;
});

const binoProbeForm = shell?.querySelector('[data-admin-bino-probe]');
if (binoProbeForm) {
    binoProbeForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = binoProbeForm.querySelector('[data-admin-bino-probe-button]');
        const label = binoProbeForm.querySelector('[data-admin-bino-probe-label]');
        if (!(button instanceof HTMLButtonElement) || button.disabled) return;
        button.disabled = true;
        if (label) label.textContent = 'Memeriksa model…';
        const status = shell.querySelector('[data-admin-bino-probe-status]');

        let response;
        try {
            response = await fetch(binoProbeForm.action, {
                method: 'POST',
                body: new FormData(binoProbeForm),
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
        } catch {
            if (status) status.innerHTML = '<span role="alert">Pemeriksaan gagal. Periksa koneksi lalu coba lagi.</span>';
            button.disabled = false;
            if (label) label.textContent = 'Periksa model Gemini';
            return;
        }

        let data;
        try {
            data = await response.json();
        } catch {
            data = { ok: false, message: 'Respons pemeriksaan tidak dapat dibaca.' };
        }
        if (status) {
            status.replaceChildren();
            const alert = document.createElement('span');
            alert.setAttribute('role', 'alert');
            alert.textContent = data.message ?? 'Pemeriksaan selesai.';
            if (data.checked_at) {
                const time = document.createElement('small');
                time.textContent = ` ${data.checked_at}`;
                alert.append(time);
            }
            status.append(alert);
        }
        button.disabled = false;
        if (label) label.textContent = 'Periksa model Gemini';
    });
}

shell?.querySelectorAll('[data-admin-confirm]').forEach((confirmation) => {
    const opener = confirmation.querySelector('[data-admin-confirm-open]');
    const dialog = confirmation.querySelector('dialog');
    if (!dialog?.showModal) return;

    const fallback = confirmation.querySelector('[data-admin-confirm-fallback]');
    const actions = dialog.querySelector('.es-admin-confirm__actions');
    const actionForm = fallback.querySelector('[data-admin-confirm-form]');
    if (actions && actionForm) actions.append(actionForm);
    fallback.hidden = true;
    opener.hidden = false;
    opener.addEventListener('click', () => dialog.showModal());
    dialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        closeAnimatedDialog(dialog);
    });
    dialog.querySelectorAll('form[method="dialog"] button[type="submit"]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            closeAnimatedDialog(dialog);
        });
    });
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) closeAnimatedDialog(dialog);
    });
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
    toggle.addEventListener('click', (event) => {
        event.preventDefault();
        event.stopPropagation();
        const scrollX = window.scrollX;
        const scrollY = window.scrollY;
        const reveal = input.type === 'password';
        input.type = reveal ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(reveal));
        toggle.setAttribute(
            'aria-label',
            reveal
                ? `Sembunyikan ${toggle.dataset.passwordLabel ?? 'kata sandi'}`
                : `Tampilkan ${toggle.dataset.passwordLabel ?? 'kata sandi'}`
        );
        toggle.setAttribute(
            'title',
            reveal
                ? `Sembunyikan ${toggle.dataset.passwordLabel ?? 'kata sandi'}`
                : `Tampilkan ${toggle.dataset.passwordLabel ?? 'kata sandi'}`
        );
        requestAnimationFrame(() => window.scrollTo({ left: scrollX, top: scrollY, behavior: 'instant' }));
    });
});

shell?.querySelectorAll('[data-partner-carousel]').forEach((carousel) => {
    const track = carousel.querySelector('[data-partner-carousel-track]');
    const slides = track ? Array.from(track.querySelectorAll('.es-partner-hero__photo')) : [];
    const previous = carousel.querySelector('[data-partner-carousel-previous]');
    const next = carousel.querySelector('[data-partner-carousel-next]');
    let index = 0;

    if (!track || slides.length === 0) return;
    const show = (nextIndex) => {
        index = (nextIndex + slides.length) % slides.length;
        track.scrollTo({ left: slides[index].offsetLeft - track.offsetLeft, behavior: 'smooth' });
    };
    previous?.addEventListener('click', () => show(index - 1));
    next?.addEventListener('click', () => show(index + 1));
});

shell?.querySelectorAll('[data-partner-gallery-carousel]').forEach((gallery) => {
    const track = gallery.querySelector('[data-partner-gallery-track]');
    const items = track ? Array.from(track.querySelectorAll('[data-partner-gallery-item]')) : [];
    const indicator = gallery.querySelector('[data-partner-carousel-indicator]');
    const previous = gallery.querySelector('[data-partner-gallery-prev]');
    const next = gallery.querySelector('[data-partner-gallery-next]');
    let current = 0;
    const scrollToItem = (index) => {
        if (!track || items.length === 0) return;
        current = (index + items.length) % items.length;
        items[current].scrollIntoView({ block: 'nearest', inline: 'start', behavior: 'smooth' });
    };
    previous?.addEventListener('click', () => scrollToItem(current - 1));
    next?.addEventListener('click', () => scrollToItem(current + 1));
    if (!track || items.length < 1) return;
    track.addEventListener('scroll', () => {
        if (!indicator) return;
        const left = track.scrollLeft;
        const best = items.reduce((selected, item, itemIndex) =>
            Math.abs(item.offsetLeft - left) < Math.abs(items[selected].offsetLeft - left) ? itemIndex : selected, 0);
        current = best;
        indicator.textContent = `${best + 1} dari ${items.length}`;
    }, { passive: true });
});

shell?.querySelectorAll('[data-partner-cover-dropzone]').forEach((dropzone) => {
    const input = dropzone.querySelector('[data-partner-cover-input]');
    const submit = dropzone.querySelector('[data-partner-cover-submit]');
    const label = dropzone.querySelector('[data-partner-cover-label]');
    const prevent = (event) => {
        event.preventDefault();
        event.stopPropagation();
    };
    ['dragenter', 'dragover'].forEach((name) => dropzone.addEventListener(name, (event) => {
        prevent(event);
        dropzone.classList.add('is-dragging');
    }));
    ['dragleave', 'drop'].forEach((name) => dropzone.addEventListener(name, (event) => {
        prevent(event);
        dropzone.classList.remove('is-dragging');
    }));
    dropzone.addEventListener('drop', (event) => {
        if (!(input instanceof HTMLInputElement) || !event.dataTransfer?.files?.length) return;
        input.files = event.dataTransfer.files;
        if (label) label.textContent = 'Foto siap diunggah';
        dropzone.requestSubmit();
    });
    input?.addEventListener('change', () => {
        if (input.files?.length) {
            if (label) label.textContent = 'Mengunggah foto...';
            dropzone.requestSubmit();
        }
    });
});

shell?.querySelectorAll('[data-confirm-delete]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirmDelete || 'Hapus foto ini?')) event.preventDefault();
    });
});

shell?.querySelectorAll('[data-partner-hours-closed]').forEach((closed) => {
    const prefix = closed.id.slice(0, -'-closed'.length);
    const open = document.getElementById(prefix + '-open');
    const close = document.getElementById(prefix + '-close');
    const update = () => {
        if (open instanceof HTMLInputElement) open.disabled = closed.checked;
        if (close instanceof HTMLInputElement) close.disabled = closed.checked;
        if (closed.checked) {
            if (open instanceof HTMLInputElement) open.value = '';
            if (close instanceof HTMLInputElement) close.value = '';
        }
    };
    closed.addEventListener('change', update);
    update();
});

const locationButton = shell?.querySelector('[data-partner-geolocation]');
if (locationButton) {
    const latitude = shell.querySelector('input[name="latitude"]');
    const longitude = shell.querySelector('input[name="longitude"]');
    const address = shell.querySelector('input[name="address"]');
    const status = shell.querySelector('[data-partner-location-status]');
    locationButton.addEventListener('click', () => {
        if (!navigator.geolocation) {
            if (status) status.textContent = 'Lokasi perangkat tidak tersedia. Isi alamat dan koordinat secara manual.';
            return;
        }
        if (status) status.textContent = 'Meminta lokasi perangkat...';
        navigator.geolocation.getCurrentPosition((position) => {
            if (latitude instanceof HTMLInputElement) latitude.value = position.coords.latitude.toFixed(7);
            if (longitude instanceof HTMLInputElement) longitude.value = position.coords.longitude.toFixed(7);
            if (status) status.textContent = `Lokasi dipilih: ${position.coords.latitude.toFixed(7)}, ${position.coords.longitude.toFixed(7)}.`;
        }, () => {
            if (status) status.textContent = 'Lokasi perangkat ditolak. Gunakan pencarian alamat atau isi koordinat secara manual.';
        }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 300000 });
    });
    shell.querySelector('[data-partner-location-search]')?.addEventListener('click', () => {
        const search = shell.querySelector('#partner-location-search');
        if (!(search instanceof HTMLInputElement) || search.value.trim() === '') return;
        if (address instanceof HTMLInputElement) address.value = search.value.trim();
        if (status) status.textContent = 'Alamat dipilih. Gunakan lokasi perangkat untuk menambahkan koordinat.';
    });
}

const avatarDialog = shell?.querySelector('[data-partner-avatar-dialog]');
const avatarOpen = shell?.querySelector('[data-partner-avatar-open]');
avatarOpen?.addEventListener('click', () => {
    if (avatarDialog instanceof HTMLDialogElement) avatarDialog.showModal();
});
avatarDialog?.addEventListener('cancel', (event) => {
    event.preventDefault();
    closeAnimatedDialog(avatarDialog);
});
avatarDialog?.addEventListener('click', (event) => {
    if (event.target === avatarDialog) closeAnimatedDialog(avatarDialog);
});
shell?.querySelectorAll('[data-partner-avatar-close]').forEach((button) => {
    button.addEventListener('click', () => {
        if (avatarDialog instanceof HTMLDialogElement) closeAnimatedDialog(avatarDialog);
    });
});
shell?.querySelector('[data-partner-avatar-input]')?.addEventListener('change', (event) => {
    const file = event.currentTarget.files?.[0];
    if (!file) return;
    const preview = shell.querySelector('[data-partner-avatar-preview]');
    if (!(preview instanceof HTMLImageElement)) return;
    preview.src = URL.createObjectURL(file);
    preview.hidden = false;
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


const complaintForm = shell?.querySelector('[data-about-complaint-form]');
if (complaintForm) {
    const complaintPanel = complaintForm.closest('details');
    const submitButton = complaintForm.querySelector('[data-about-complaint-submit]');
    const submitLabel = submitButton.querySelector('[data-about-submit-label]');
    const formStatus = complaintForm.querySelector('[data-about-form-status]');
    const pageFeedback = shell.querySelector('[data-about-complaint-feedback]');
    const idleLabel = submitLabel.textContent;

    const clearFieldError = (name) => {
        const field = Array.from(complaintForm.elements).find((element) => element.name === name);
        const error = complaintForm.querySelector(`[data-about-error="${name}"]`);
        field?.removeAttribute('aria-invalid');
        if (error) error.textContent = '';
    };

    const clearErrors = () => {
        complaintForm.querySelectorAll('[data-about-error]').forEach((error) => clearFieldError(error.dataset.aboutError));
        formStatus.textContent = '';
    };

    const showPageFeedback = (message) => {
        pageFeedback.hidden = false;
        pageFeedback.textContent = message;
    };

    complaintForm.addEventListener('input', (event) => {
        if (event.target.name) clearFieldError(event.target.name);
    });
    complaintForm.addEventListener('change', (event) => {
        if (event.target.name) clearFieldError(event.target.name);
    });
    complaintForm.addEventListener('reset', () => {
        window.setTimeout(() => {
            clearErrors();
            complaintPanel.open = false;
            complaintPanel.querySelector('summary').focus();
        }, 0);
    });

    complaintForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!complaintForm.reportValidity() || complaintForm.getAttribute('aria-busy') === 'true') return;

        clearErrors();
        complaintForm.setAttribute('aria-busy', 'true');
        submitButton.disabled = true;
        submitLabel.textContent = submitLabel.dataset.loadingLabel;

        let response;
        try {
            response = await fetch(complaintForm.action, {
                method: 'POST',
                body: new FormData(complaintForm),
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
        } catch {
            formStatus.textContent = 'Pengaduan belum terkirim karena koneksi bermasalah. Periksa koneksi lalu coba lagi.';
            complaintForm.removeAttribute('aria-busy');
            submitButton.disabled = false;
            submitLabel.textContent = idleLabel;
            return;
        }

        let result;
        try {
            result = await response.json();
        } catch {
            result = null;
        }

        if (response.status === 422 && result?.errors) {
            Object.entries(result.errors).forEach(([name, messages]) => {
                const field = Array.from(complaintForm.elements).find((element) => element.name === name);
                const error = complaintForm.querySelector(`[data-about-error="${name}"]`);
                if (!field || !error) return;
                field.setAttribute('aria-invalid', 'true');
                error.textContent = Array.isArray(messages) ? messages[0] : 'Periksa kembali isian ini.';
            });
            formStatus.textContent = 'Periksa kembali isian yang ditandai sebelum mengirim.';
            complaintForm.querySelector('[aria-invalid="true"]')?.focus();
        } else if (response.ok && typeof result?.message === 'string') {
            complaintForm.reset();
            showPageFeedback(result.message);
        } else if (response.status === 429) {
            formStatus.textContent = 'Terlalu banyak pengiriman. Silakan coba lagi beberapa menit kemudian.';
        } else if (response.status === 419) {
            formStatus.textContent = 'Sesi formulir telah berakhir. Muat ulang halaman sebelum mencoba lagi.';
        } else {
            formStatus.textContent = 'Pengaduan belum tersimpan. Terjadi kendala pada layanan, silakan coba lagi nanti.';
        }

        complaintForm.removeAttribute('aria-busy');
        submitButton.disabled = false;
        submitLabel.textContent = idleLabel;
    });
}
