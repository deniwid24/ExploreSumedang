@extends('layouts.auth')

@php
    $admin = $admin ?? false;
    $variant = $admin ? 'admin' : 'mitra';
    $registrationOpen = ! $admin && app(\App\Http\PartnerRegistration::class)->isAvailable();
@endphp

@section('title', $admin ? 'Login Admin' : 'Masuk Akun')
@section('auth-screen', $variant)

@section('content')
    <div class="es-auth-login__intro">
        @if($admin)<span class="es-auth-login__badge">Portal Admin</span>@endif
        <h1 id="es-auth-title">{{ $admin ? 'Masuk Admin' : 'Masuk Akun' }}</h1>
        <p>{{ $admin ? 'Akses konsol operasional & manajemen platform.' : 'Masuk dengan email dan kata sandi akun Anda.' }}</p>
    </div>

    <form class="es-auth-login__panel" method="POST" action="{{ route($admin ? 'admin.login.store' : 'login.store') }}" data-es-auth-form>
        @csrf
        @if(! $admin && session('password_changed'))
            <x-explore.alert tone="success">Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.</x-explore.alert>
        @endif
        @if(! $admin && session('partner_account_suspended'))
            <x-explore.alert tone="warning">Akses akun mitra ditangguhkan.</x-explore.alert>
        @endif
        @if($errors->any())
            <x-explore.alert tone="danger">Periksa kembali data masuk Anda.</x-explore.alert>
        @endif
        <x-explore.auth-field name="email" :label="$admin ? 'Email Administrator' : 'Email'" type="email"
            placeholder="nama@domain.com" :value="is_string(old('email')) ? old('email') : null"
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
                <a href="{{ route('password.request') }}">Lupa Kata Sandi?</a>
            @endunless
        </div>

        <x-explore.button class="es-auth-page__action" type="submit" data-es-auth-submit data-loading-label="Memproses masuk…">
            <span data-es-submit-label>{{ $admin ? 'Masuk ke Dashboard' : 'Masuk' }}</span>
            <img src="{{ asset('images/auth-v2/'.$variant.'-arrow.svg') }}" alt="">
        </x-explore.button>

        @if($admin)
            <p class="es-auth-login__restriction"><img src="{{ asset('images/auth-v2/admin-lock.svg') }}" alt="">Akses terbatas untuk administrator</p>
        @else
            <div class="es-auth-login__registration">
                @if($registrationOpen)
                    <p>Belum memiliki akun? <a href="{{ route('partner-applications.create') }}">Daftar Mitra</a></p>
                @else
                    <p>Pendaftaran mitra belum dibuka.</p>
                @endif
            </div>
        @endif
    </form>
@endsection
