@props(['screen'])

@php
    $register = $screen === 'register';
    $verification = in_array($screen, ['email', 'otp'], true);
    $backRoute = match ($screen) {
        'otp' => 'partner-email-verification.check',
        'email' => 'dashboard',
        default => 'home',
    };
    $backLabel = match ($screen) {
        'otp' => 'Kembali ke Cek Email',
        'email' => 'Kembali ke akun',
        default => 'Kembali ke beranda',
    };
@endphp

<header class="es-auth-page__header">
    @if($register || $verification)
        <a class="es-auth-page__back" href="{{ route($backRoute) }}" aria-label="{{ $backLabel }}">
            <img src="{{ asset('images/auth-v2/'.($register ? 'register-back' : 'email-back').'.svg') }}" alt="">
        </a>
    @endif
    <a class="es-auth-page__brand" href="{{ route('home') }}" aria-label="Explore Sumedang, beranda">
        <img src="{{ asset('images/auth-v2/'.($verification ? 'email-brand' : 'brand').'.png') }}" alt="">
        @if($verification)<span>Explore Sumedang</span>@endif
    </a>
    @if($verification)
        <a class="es-auth-page__account" href="{{ route('dashboard') }}" aria-label="Akun saya">
            <span><img src="{{ asset('images/auth-v2/email-account.svg') }}" alt=""></span>
        </a>
    @endif
</header>
