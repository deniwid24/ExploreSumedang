@extends('layouts.auth')

@php
    $admin = $admin ?? false;
    $variant = $admin ? 'admin' : 'mitra';
    $registrationOpen = ! $admin && app(\App\Http\PartnerRegistration::class)->isAvailable();
@endphp

@section('title', $admin ? 'Login Admin' : 'Login Mitra')
@section('auth-screen', $variant)

@section('content')
    <div class="es-auth-login__intro">
        @if($admin)<span class="es-auth-login__badge">Portal Admin</span>@endif
        <h1 id="es-auth-title">{{ $admin ? 'Masuk Admin' : 'Masuk Mitra' }}</h1>
        <p>{{ $admin ? 'Akses konsol operasional & manajemen platform.' : 'Kelola etalase usaha dan destinasi Anda.' }}</p>
    </div>

    <form class="es-auth-login__panel" method="POST" action="{{ route($admin ? 'admin.login.store' : 'login.store') }}" data-es-auth-form>
        @csrf
        @if(! $admin && session('partner_account_suspended'))
            <x-explore.alert tone="warning">Akses akun mitra ditangguhkan.</x-explore.alert>
        @endif
        @if($errors->any())
            <x-explore.alert tone="danger">Periksa kembali data masuk Anda.</x-explore.alert>
        @endif
        <x-explore.auth-field name="email" :label="$admin ? 'Email Administrator' : 'Email Usaha'" type="email"
            :placeholder="$admin ? 'nama@domain.com' : 'nama@usaha.com'" :value="is_string(old('email')) ? old('email') : null"
            :leading-icon="$admin ? asset('images/auth-v2/admin-email.svg') : null"
            :trailing-icon="$admin ? null : asset('images/auth-v2/mitra-email.svg')"
            autocomplete="username" maxlength="255" required />
        <x-explore.auth-field name="password" label="Kata Sandi" type="password"
            :placeholder="$admin ? '••••••••••••' : '••••••••'"
            :leading-icon="$admin ? asset('images/auth-v2/admin-key.svg') : null"
            :reveal-icon="asset('images/auth-v2/'.$variant.'-eye.svg')"
            autocomplete="current-password" maxlength="1024" reveal required />

        <div class="es-auth-login__options">
            <x-explore.auth-field name="remember" label="Ingat Saya" type="checkbox"
                :checked="in_array(old('remember'), ['1', 1, true], true)" />
            @unless($admin)
                <span class="es-auth-login__unavailable">Reset sandi belum tersedia</span>
            @endunless
        </div>

        <x-explore.button class="es-auth-page__action" type="submit" data-es-auth-submit data-loading-label="Memproses masuk…">
            <span data-es-submit-label>{{ $admin ? 'Masuk ke Dashboard' : 'Masuk' }}</span>
            <img src="{{ asset('images/auth-v2/'.$variant.'-arrow.svg') }}" alt="">
        </x-explore.button>

        @if($admin)
            <p class="es-auth-login__restriction"><img src="{{ asset('images/auth-v2/admin-lock.svg') }}" alt="">Akses terbatas untuk administrator</p>
        @else
            <p class="es-auth-login__divider">atau</p>
            <x-explore.button class="es-auth-page__action es-auth-login__google" variant="secondary" disabled>
                <img src="{{ asset('images/auth-v2/mitra-google.svg') }}" alt="">
                Google Login belum tersedia
            </x-explore.button>
        @endif
    </form>

    @unless($admin)
        <p class="es-auth-login__footer">
            @if($registrationOpen)
                Belum punya akun? <a href="{{ route('partner-applications.create') }}">Daftar Mitra</a>
            @else
                Pendaftaran mitra belum dibuka.
            @endif
        </p>
    @endunless
@endsection
