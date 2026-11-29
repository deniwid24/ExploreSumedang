<div class="es-bino-composer" role="group" aria-labelledby="bino-message-label" aria-describedby="bino-status">
    <label id="bino-message-label" for="bino-message" class="sr-only">Pesan untuk Bino AI</label>
    <div class="es-bino-composer__actions">
        <button class="es-button es-button--secondary es-button--icon" type="button" disabled aria-label="Tambah gambar">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8" cy="9" r="1.25"/><path d="m4 17 5-4 3 2 4-5 5 5"/></svg>
        </button>
        <div class="es-bino-composer__field">
            <textarea id="bino-message" rows="1" placeholder="Pesan untuk Bino AI..." disabled aria-describedby="bino-status"></textarea>
            <button class="es-button es-button--secondary es-button--icon" type="button" disabled aria-label="Mikrofon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false"><rect x="9" y="3" width="6" height="12" rx="3"/><path d="M6 11v1a6 6 0 0 0 12 0v-1m-6 7v3m-3 0h6"/></svg>
            </button>
        </div>
        <button class="es-button es-button--primary es-button--icon es-bino-composer__send" type="button" disabled aria-label="Kirim pesan">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                <path d="M12 20V4m-7 7 7-7 7 7"/>
            </svg>
        </button>
    </div>
</div>
