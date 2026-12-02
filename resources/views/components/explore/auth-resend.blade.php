@props(['seconds', 'check' => false])

<form class="es-auth-resend" method="POST"
    action="{{ route($check ? 'partner-email-verification.check.resend' : 'partner-email-verification.resend') }}"
    data-es-auth-form>
    @csrf
    @if($check)<span>Belum menerima kode?</span>@endif
    <button type="submit" data-es-auth-submit data-loading-label="Mengirim kode…"
        data-es-resend @disabled($seconds > 0)>
        <span data-es-submit-label>{{ $check ? 'Kirim Sekarang' : 'Kirim ulang kode OTP sekarang' }}</span>
    </button>
    @if($seconds > 0)
        <p data-es-resend-timer="{{ $seconds }}">Tunggu <span>{{ $seconds }}</span> detik sebelum meminta kode baru.</p>
    @endif
</form>
