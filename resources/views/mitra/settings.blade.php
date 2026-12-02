@extends('layouts.mitra')
@section('title', 'Pengaturan Akun')
@section('partner-header', 'settings')
@section('partner-main-class', 'es-partner-settings')

@section('content')
    <x-explore.partner-heading title="Pengaturan Akun" description="Kelola informasi akun dan preferensi Anda." />
    <section class="es-partner-card es-partner-account" aria-label="Profil mitra">
        <span class="es-partner-account__avatar"><x-explore.partner-icon name="account" /></span>
        <div>
            <h2>{{ $partner->name }}</h2>
            <p>{{ $partner->email }}</p>
            <x-explore.button variant="secondary" disabled><x-explore.partner-icon name="camera-account" />Foto akun belum tersedia</x-explore.button>
        </div>
    </section>
    <section class="es-partner-settings__menu" aria-labelledby="mitra-account-menu">
        <h2 class="es-partner-eyebrow" id="mitra-account-menu">Menu Akun</h2>
        <details class="es-partner-card" @if($errors->hasAny(['name', 'email', 'role', 'email_verified_at'])) open @endif>
            <summary class="es-partner-setting-item">
                <span class="es-partner-setting-item__icon"><x-explore.partner-icon name="account-info" /></span>
                <span><strong>Informasi Akun</strong><small>Perbarui nama profil Anda</small></span>
                <x-explore.partner-icon name="account-chevron" />
            </summary>
            <form class="es-partner-form" action="{{ route('mitra.settings.update') }}" method="POST">
                @csrf
                @method('PATCH')
                <x-explore.auth-field name="name" label="Nama" :value="old('name', $partner->name)" autocomplete="name" maxlength="255" required />
                <x-explore.auth-field name="email" label="Email akun" type="email" :value="$partner->email" disabled />
                <x-explore.auth-field name="role" label="Peran" value="Mitra" disabled />
                <x-explore.button type="submit">Simpan Nama</x-explore.button>
            </form>
        </details>
        <details class="es-partner-card" @if($errors->hasAny(['current_password', 'password'])) open @endif>
            <summary class="es-partner-setting-item">
                <span class="es-partner-setting-item__icon"><x-explore.partner-icon name="account-password" /></span>
                <span><strong>Ubah Kata Sandi</strong><small>Kelola keamanan sandi Anda</small></span>
                <x-explore.partner-icon name="account-chevron" />
            </summary>
            <form class="es-partner-form" action="{{ route('mitra.settings.password') }}" method="POST">
                @csrf
                @method('PATCH')
                <x-explore.auth-field name="current_password" label="Kata sandi saat ini" type="password" reveal autocomplete="current-password" required />
                <x-explore.auth-field name="password" label="Kata sandi baru" type="password" reveal autocomplete="new-password" required hint="Minimal 12 karakter, maksimal 72 byte." />
                <x-explore.auth-field name="password_confirmation" label="Konfirmasi kata sandi baru" type="password" reveal autocomplete="new-password" required />
                <x-explore.button type="submit">Perbarui Kata Sandi</x-explore.button>
            </form>
        </details>
        <a class="es-partner-card es-partner-setting-item" href="{{ route('about.index') }}">
            <span class="es-partner-setting-item__icon"><x-explore.partner-icon name="account-help" /></span>
            <span><strong>Bantuan</strong><small>Informasi layanan ExploreSumedang</small></span>
            <x-explore.partner-icon name="account-chevron" />
        </a>
    </section>
    <x-explore.logout class="es-partner-logout" :icon-src="asset('images/partner-v2/account-logout.svg')" />
@endsection
