<form class="es-bino-composer" action="{{ route('bino-ai.ask') }}" method="post"
    data-bino-composer data-reset-url="{{ route('bino-ai.reset') }}" aria-labelledby="bino-message-label" aria-describedby="bino-status">
    @csrf
    <label id="bino-message-label" for="bino-message" class="sr-only">Pesan untuk Bino AI</label>
    <div class="es-bino-composer__actions">
        <div class="es-bino-composer__field">
            <textarea id="bino-message" name="message" rows="1" maxlength="500" required
                placeholder="Tanyakan wisata, kuliner, atau UMKM Sumedang..." aria-describedby="bino-status"></textarea>
        </div>
        <button class="es-button es-button--icon es-bino-composer__send" type="submit" aria-label="Kirim pesan">
            <img src="{{ asset('images/bino-v2/send.svg') }}" alt="">
        </button>
    </div>
</form>
