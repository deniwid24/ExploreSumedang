const page = document.querySelector('[data-bino]');
const form = document.querySelector('[data-bino-composer]');

if (page && form) {
    const input = form.elements.message;
    const send = form.querySelector('button[type="submit"]');
    const reset = page.querySelector('[data-bino-reset]');
    const status = page.querySelector('[data-bino-status]');
    const thread = page.querySelector('[data-bino-thread]');
    const starters = page.querySelector('[data-bino-starters]');
    const tip = starters.querySelector('.es-bino__tip');
    const starterFollowUp = tip.nextElementSibling;
    const pending = page.querySelector('[data-bino-pending]');
    const initialStatus = status.textContent.trim();
    const formatMoney = new Intl.NumberFormat('id-ID');
    let busy = false;

    class BinoRequestError extends Error {}

    page.querySelectorAll('[data-bino-catalog-photo]').forEach((image) => {
        const showFallback = () => {
            const fallback = image.parentElement.querySelector('[data-bino-image-fallback]');
            if (!fallback) return;
            fallback.hidden = false;
            image.remove();
        };
        image.addEventListener('error', showFallback, { once: true });
        if (image.complete && image.naturalWidth === 0) showFallback();
    });

    function announce(message, error = false) {
        status.textContent = message;
        status.classList.toggle('es-bino-state--error', error);
    }

    function setBusy(next) {
        busy = next;
        form.setAttribute('aria-busy', String(next));
        send.disabled = next;
        reset.disabled = next;
    }

    function resizeInput() {
        input.style.height = 'auto';
        const height = Math.min(input.scrollHeight, 144);
        input.style.height = `${height}px`;
        input.classList.toggle('is-scrollable', input.scrollHeight > 144);
    }

    function duplicate(template) {
        return page.querySelector(`[data-bino-${template}]`).content.cloneNode(true);
    }

    function buildMessage(role, message, notice = '') {
        const fragment = duplicate(role);
        fragment.querySelector('[data-bino-text]').textContent = message;
        const detail = fragment.querySelector('[data-bino-notice]');
        if (detail) {
            detail.textContent = notice;
            detail.hidden = !notice;
        }
        return fragment;
    }

    function appendMessage(fragment) {
        thread.append(fragment);
        while (thread.children.length > 10) thread.firstElementChild.remove();
        thread.lastElementChild.scrollIntoView({ block: 'nearest' });
    }

    function safeUrl(value) {
        try {
            const url = new URL(value, window.location.origin);
            return url.origin === window.location.origin && ['https:', 'http:'].includes(url.protocol) ? url.href : null;
        } catch {
            return null;
        }
    }

    function showCards(cards, items) {
        const nodes = items.map((item) => {
            const fragment = duplicate('card');
            const text = (key, value) => { fragment.querySelector(`[data-bino-${key}]`).textContent = value; };
            text('title', item.title);
            text('category', item.category);
            text('location', item.location || 'Kecamatan belum tersedia');
            text('rating', item.rating === null
                ? 'Belum ada rating'
                : `${item.rating.toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 })} / 5 · ${item.reviewCount} ulasan`);
            text('price', item.id.startsWith('wisata:') ? (item.price ?? 'Harga tiket belum tersedia') : '');

            const link = fragment.querySelector('[data-bino-link]');
            const detailUrl = safeUrl(item.detailUrl);
            if (detailUrl) link.href = detailUrl;
            else link.remove();

            const placeholder = fragment.querySelector('[data-bino-placeholder]');
            const photo = item.image?.url ? safeUrl(item.image.url) : null;
            if (photo) {
                const img = document.createElement('img');
                img.src = photo;
                img.alt = item.image.alt || '';
                img.loading = 'lazy';
                img.addEventListener('error', () => img.replaceWith(placeholder), { once: true });
                placeholder.replaceWith(img);
            }

            const category = item.id.startsWith('wisata:') ? 'wisata' : item.category.toLowerCase();
            const icon = new Map([['wisata', 'nature'], ['kuliner', 'food'], ['kerajinan', 'craft'], ['oleh-oleh', 'souvenir']]).get(category);
            if (icon) {
                const illustration = placeholder.querySelector('img');
                illustration.src = new URL(`${icon}.svg`, illustration.src).href;
                placeholder.dataset.catalogIcon = icon;
            }

            const facts = fragment.querySelector('[data-bino-facts]');
            const entries = [
                ...Object.entries(item.hours).map(([day, hours]) => `${day} ${hours}`),
                ...item.menu.map((product) => {
                    const price = product.price_rupiah === 0 ? 'Gratis' : `Rp ${formatMoney.format(product.price_rupiah)}`;
                    return `${product.name || 'Produk'} · ${price}${product.unit ? ` / ${product.unit}` : ''}`;
                }),
            ];
            if (!item.hours || !Object.keys(item.hours).length) entries.unshift('Jam operasional belum tersedia');
            if (item.id.startsWith('umkm:') && !item.menu.length) entries.push('Harga produk belum tersedia');
            entries.forEach((entry) => {
                const row = document.createElement('li');
                row.textContent = entry;
                facts.append(row);
            });
            return fragment;
        });
        cards.replaceChildren(...nodes);
        cards.parentElement.hidden = nodes.length === 0;
    }

    function showFollowUps(followUps, items) {
        const buttons = items.map((text) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.binoPrompt = text;
            button.textContent = text;
            return button;
        });
        followUps.replaceChildren(...buttons);
        followUps.parentElement.hidden = buttons.length === 0;
    }

    async function post(url, body) {
        const response = await fetch(url, {
            method: 'POST',
            cache: 'no-store',
            signal: AbortSignal.timeout(17000),
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': form.elements._token.value,
            },
            body: JSON.stringify(body),
        });
        if (response.status === 429) throw new BinoRequestError('Terlalu banyak permintaan. Coba beberapa saat lagi.');
        if (response.status === 419) throw new BinoRequestError('Sesi berakhir. Muat ulang halaman dan coba lagi.');
        if (response.status === 409) throw new BinoRequestError('Tunggu hingga permintaan sebelumnya selesai.');
        if (!response.ok) throw new BinoRequestError('Bino belum bisa memproses permintaan. Coba lagi.');
        return response.json();
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const message = input.value.trim();
        if (busy || !message || message.length > 500) return;

        input.value = '';
        resizeInput();
        setBusy(true);
        announce(pending.textContent.trim());
        appendMessage(buildMessage('user', message));
        pending.hidden = false;
        pending.scrollIntoView({ block: 'nearest' });

        try {
            const result = await post(form.action, { message });
            const reply = buildMessage('assistant', result.answer, result.notice ?? 'Pilihan disusun oleh Gemini dari katalog publik.');
            showCards(reply.querySelector('[data-bino-cards]'), result.cards);
            showFollowUps(reply.querySelector('[data-bino-follow-ups]'), result.followUps);
            const previousFollowUp = thread.querySelector('.es-bino__follow-up:not([hidden])');
            if (previousFollowUp) previousFollowUp.hidden = true;
            reply.querySelector('.es-bino__follow-up').before(tip);
            starters.hidden = true;
            appendMessage(reply);
            announce(initialStatus);
        } catch (error) {
            announce(error instanceof BinoRequestError ? error.message : 'Jawaban belum dapat dimuat. Coba lagi.', true);
            if (!input.value) input.value = message;
            status.scrollIntoView({ block: 'nearest' });
        } finally {
            pending.hidden = true;
            setBusy(false);
        }
    });

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            if (!busy) form.requestSubmit();
        }
    });
    input.addEventListener('input', resizeInput);
    window.addEventListener('resize', resizeInput);
    resizeInput();

    page.addEventListener('click', (event) => {
        const prompt = event.target.closest('[data-bino-prompt]');
        if (!prompt || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        if (busy) return;
        input.value = prompt.dataset.binoPrompt;
        form.requestSubmit();
    });

    reset.addEventListener('click', async () => {
        if (busy) return;
        setBusy(true);
        try {
            await post(form.dataset.resetUrl, {});
            starterFollowUp.before(tip);
            thread.replaceChildren();
            starters.hidden = false;
            input.value = '';
            resizeInput();
            announce('Percakapan direset. ' + initialStatus);
            input.focus();
        } catch {
            announce('Percakapan belum bisa direset. Coba lagi.', true);
        } finally {
            setBusy(false);
        }
    });
}
