@extends('layouts.mitra')
@section('title', 'Pengaturan Akun')
@section('partner-header', 'settings')
@section('partner-main-class', 'es-partner-settings')

@section('content')
    <link rel="stylesheet" href="/mitra-avatar-v310-1.css">
    <x-explore.partner-heading title="Pengaturan Akun" description="Kelola informasi akun dan preferensi Anda." />
    <section class="es-partner-card es-partner-account" aria-label="Profil mitra" data-partner-avatar>
        <span class="es-partner-account__avatar">
            @if($partner->profile_photo_path)
                <img src="{{ route('mitra.settings.photo') }}" alt="Foto profil {{ $partner->name }}">
            @else
                <x-explore.partner-icon name="account" />
            @endif
            <button type="button" class="es-partner-account__camera" data-partner-avatar-open
                title="Ubah foto profil" aria-label="Ubah foto profil">
                <x-explore.partner-icon name="camera-account" />
            </button>
        </span>
        <div>
            <h2>{{ $partner->name }}</h2>
            <p>{{ $partner->email }}</p>
        </div>
    </section>
    <dialog class="es-partner-avatar-dialog" data-partner-avatar-dialog aria-label="Ubah Foto Profil">
        <div class="es-partner-avatar-dialog__header">
            <h2>Ubah Foto Profil</h2>
            <button type="button" class="es-partner-avatar-dialog__close" data-partner-avatar-close aria-label="Tutup">×</button>
        </div>
        <form action="{{ route('mitra.settings.photo.update') }}" method="POST" enctype="multipart/form-data"
            class="es-partner-avatar-form">
            @csrf
            <label class="es-partner-avatar-preview" for="partner-profile-photo" data-partner-avatar-preview-label>
                @if($partner->profile_photo_path)
                    <img src="{{ route('mitra.settings.photo') }}" alt="Pratinjau foto profil" data-partner-avatar-preview>
                @else
                    <span>Belum ada foto dipilih</span>
                    <img alt="Pratinjau foto baru" data-partner-avatar-preview hidden>
                @endif
            </label>
            <input class="es-partner-file" id="partner-profile-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" data-partner-avatar-input>
            <small>JPG, JPEG, PNG, atau WebP. Maksimal 2 MB.</small>
            @error('photo')<x-explore.validation-error>{{ $message }}</x-explore.validation-error>@enderror
            <div class="es-partner-avatar-actions">
                <button class="es-button es-button--secondary" type="button" data-partner-avatar-close>Batal</button>
                <button class="es-button" type="submit">Simpan Foto</button>
            </div>
        </form>
    </dialog>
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
        <a class="es-partner-card es-partner-setting-item" href="{{ route('mitra.help') }}">
            <span class="es-partner-setting-item__icon"><x-explore.partner-icon name="account-help" /></span>
            <span><strong>Pusat Bantuan Mitra</strong><small>Informasi layanan ExploreSumedang</small></span>
            <x-explore.partner-icon name="account-chevron" />
        </a>
    </section>
@endsection
