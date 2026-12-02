@extends('layouts.auth')

@section('title', 'Verifikasi OTP')
@section('auth-screen', 'otp')

@section('content')
    <div class="es-auth-otp__symbol" aria-hidden="true">
        <span><img src="{{ asset('images/auth-v2/otp-shield.svg') }}" alt=""></span>
    </div>
    <h1 id="es-auth-title">Verifikasi OTP</h1>
    <p class="es-auth-verify__description">Masukkan 6 digit kode rahasia dari email yang telah terdaftar.</p>

    @if($deliveryNotice)
        <x-explore.alert :tone="$deliveryNotice === \App\Http\PartnerEmailVerification::DELIVERY_FAILED ? 'warning' : 'success'">{{ $deliveryNotice }}</x-explore.alert>
    @endif
    @error('otp')
        <p id="es-otp-error" class="es-auth-otp__error" role="alert">{{ $message }}</p>
    @enderror

    @if($canVerify)
        <form class="es-auth-otp__form" action="{{ route('partner-email-verification.store') }}" method="POST" data-es-auth-form>
            @csrf
            <div class="es-auth-otp__code" data-es-otp>
                <label for="otp" class="sr-only">Kode verifikasi enam digit</label>
                <input id="otp" name="otp" type="text" class="es-control" inputmode="numeric" autocomplete="one-time-code"
                    pattern="[0-9]{6}" maxlength="6" spellcheck="false" required
                    @error('otp') aria-invalid="true" aria-describedby="es-otp-validity es-otp-error"
                    @else aria-describedby="es-otp-validity" @enderror>
                <div class="es-auth-otp__slots" aria-hidden="true" hidden>
                    @for($index = 0; $index < 6; $index++)
                        <span></span>
                    @endfor
                </div>
            </div>
            <p id="es-otp-validity" class="es-auth-otp__validity"><img src="{{ asset('images/auth-v2/otp-clock.svg') }}" alt="">Kode berlaku selama 10 menit</p>
            <div class="es-auth-otp__warning">
                <img src="{{ asset('images/auth-v2/otp-warning.svg') }}" alt="">
                <div>
                    <strong>Perlindungan Akun</strong>
                    <p>Jangan bagikan kode verifikasi ini kepada siapa pun termasuk pihak resmi platform.</p>
                </div>
            </div>
            <x-explore.button class="es-auth-page__action" type="submit" data-es-auth-submit data-loading-label="Memverifikasi…">
                <span data-es-submit-label>Verifikasi &amp; Lanjutkan</span>
                <img src="{{ asset('images/auth-v2/otp-arrow.svg') }}" alt="">
            </x-explore.button>
        </form>
    @else
        <p class="es-auth-otp__empty">Kirim kode baru untuk memverifikasi email akun Anda.</p>
    @endif

    <x-explore.auth-resend :seconds="$resendAfter" />
    <p class="es-auth-otp__footnote">Setelah verifikasi berhasil, pengajuan mitra Anda tetap menunggu peninjauan tim kurator Explore Sumedang.</p>
@endsection
