<div class="es-bino-composer" role="group" aria-labelledby="bino-message-label" aria-describedby="bino-status">
    <label id="bino-message-label" for="bino-message" class="sr-only">Pesan untuk Bino AI</label>
    <div class="es-bino-composer__actions">
        <button class="es-button es-button--icon" type="button" disabled aria-label="Tambah gambar">
            <img src="{{ asset('images/bino-v2/image.svg') }}" alt="">
        </button>
        <div class="es-bino-composer__field">
            <textarea id="bino-message" rows="1" placeholder="Tanya apa saja ke Bino AI..." disabled aria-describedby="bino-status"></textarea>
            <button class="es-button es-button--icon" type="button" disabled aria-label="Mikrofon">
                <img src="{{ asset('images/bino-v2/microphone.svg') }}" alt="">
            </button>
        </div>
        <button class="es-button es-button--icon es-bino-composer__send" type="button" disabled aria-label="Kirim pesan">
            <img src="{{ asset('images/bino-v2/send.svg') }}" alt="">
        </button>
    </div>
</div>
