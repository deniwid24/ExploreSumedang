@extends('layouts.auth')

@section('title', 'Cek Email')
@section('auth-screen', 'email')

@section('content')
    <div class="es-auth-email__symbol" aria-hidden="true">
        <span class="es-auth-email__symbol-core"><img src="{{ asset('images/auth-v2/email-mail.svg') }}" alt=""></span>
        <span class="es-auth-email__symbol-bolt"><img src="{{ asset('images/auth-v2/email-bolt.svg') }}" alt=""></span>
    </div>

    <h1 id="es-auth-title">Cek Email Anda</h1>
    @if($deliveryNotice === \App\Http\PartnerEmailVerification::DELIVERY_SENT)
        <p class="es-auth-verify__description" role="status">Layanan email menerima kode verifikasi 6 digit untuk dikirim.</p>
    @elseif($deliveryNotice)
        <p class="es-auth-verify__description" role="status">{{ $deliveryNotice }}</p>
    @else
        <p class="es-auth-verify__description">Periksa email terdaftar Anda untuk kode verifikasi 6 digit.</p>
    @endif

    <p class="es-auth-email__masked">
        <img src="{{ asset('images/auth-v2/email-verified.svg') }}" alt="">
        <span>{{ $maskedEmail }}</span>
    </p>

    <div class="es-auth-email__tip">
        <span><img src="{{ asset('images/auth-v2/email-info.svg') }}" alt=""></span>
        <p>Belum menerima email? Silakan periksa folder <strong>Spam</strong> atau <strong>Promosi</strong> di kotak masuk Anda.</p>
    </div>

    <div class="es-auth-email__actions">
        <a class="es-button es-button--primary es-auth-page__action" href="{{ route('partner-email-verification.show') }}">
            Masukkan Kode Verifikasi <img src="{{ asset('images/auth-v2/email-key.svg') }}" alt="">
        </a>
        <p class="es-auth-email__inbox"><img src="{{ asset('images/auth-v2/email-open.svg') }}" alt="">Buka aplikasi email Anda</p>
    </div>

    <x-explore.auth-resend :seconds="$resendAfter" check />
@endsection
