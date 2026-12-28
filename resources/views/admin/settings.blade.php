@extends('layouts.admin')
@section('title', 'Pengaturan Akun')
@section('admin-main-class', 'es-admin-operations es-ops-settings')

@section('content')
    <x-explore.admin-operations-heading title="Pengaturan Akun" description="Kelola profil dan keamanan akun administrator.">
        <x-explore.admin-badge status="active" label="Sesi ini aktif" />
        <a class="es-button es-button--secondary" href="{{ route('admin.settings.contacts') }}">Kelola kontak publik</a>
    </x-explore.admin-operations-heading>

    <div class="es-ops-settings__grid">
        <section class="es-admin-panel es-ops-card es-ops-settings__profile" aria-labelledby="es-admin-settings-profile">
            <h2 id="es-admin-settings-profile"><x-explore.admin-icon name="ops-settings-profile" />Profil Administrator</h2>
            <p>Perbarui nama tampilan akun.</p>
            <div class="es-ops-identity">
                <span class="es-admin-avatar" data-admin-photo-avatar>
                    @if($administrator->profile_photo_path)
                        <img src="{{ route('admin.settings.photo') }}" alt="Foto profil {{ $administrator->name }}" data-admin-photo-avatar-image>
                    @else
                        <x-explore.admin-icon name="ops-settings-avatar" />
                    @endif
                </span>
                <div><strong>{{ $administrator->name }}</strong><p>Administrator</p></div>
                <x-explore.button variant="secondary" type="button" data-admin-photo-open>Ubah Foto</x-explore.button>
            </div>
            <dialog class="es-admin-photo-dialog" data-admin-photo-dialog aria-labelledby="admin-photo-title">
                <form method="POST" action="{{ route('admin.settings.photo.update') }}" enctype="multipart/form-data" class="es-admin-photo-form">
                    @csrf
                    <header>
                        <h2 id="admin-photo-title">Ubah Foto</h2>
                        <button type="button" data-admin-photo-close aria-label="Tutup">×</button>
                    </header>
                    <label class="es-admin-photo-preview" for="admin-profile-photo" data-admin-photo-preview-label>
                        @if($administrator->profile_photo_path)
                            <img src="{{ route('admin.settings.photo') }}" alt="Pratinjau foto profil" data-admin-photo-preview>
                        @else
                            <span>Belum ada foto dipilih</span>
                            <img alt="Pratinjau foto baru" data-admin-photo-preview hidden>
                        @endif
                    </label>
                    <input id="admin-profile-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" data-admin-photo-input>
                    <small>JPG, PNG, atau WebP. Maksimal 2 MB.</small>
                    @error('photo')<x-explore.validation-error>{{ $message }}</x-explore.validation-error>@enderror
                    <div class="es-admin-photo-actions">
                        <x-explore.button variant="secondary" type="button" data-admin-photo-close>Batal</x-explore.button>
                        <x-explore.button type="submit">Simpan</x-explore.button>
                    </div>
                </form>
            </dialog>
            <form class="es-ops-form" method="POST" action="{{ route('admin.settings.update') }}">
                @csrf @method('PATCH')
                <x-explore.auth-field name="name" label="Nama pengguna" :value="old('name', $administrator->name)" maxlength="255" required autocomplete="name" />
                <x-explore.auth-field name="email" label="Email akun" type="email" :value="$administrator->email" disabled hint="Perubahan email belum tersedia." />
                <x-explore.auth-field name="role" label="Role akun" value="Administrator" disabled />
                <div class="es-admin-actions"><x-explore.button type="submit">Simpan Profil</x-explore.button></div>
            </form>
        </section>

        <section class="es-admin-panel es-ops-card es-ops-settings__security" aria-labelledby="es-admin-settings-password">
            <h2 id="es-admin-settings-password"><x-explore.admin-icon name="ops-settings-security" />Keamanan & Kata Sandi</h2>
            <p>Verifikasi kata sandi saat ini sebelum membuat kata sandi baru.</p>
            <form class="es-ops-form" method="POST" action="{{ route('admin.settings.password') }}">
                @csrf @method('PATCH')
                <x-explore.auth-field name="current_password" label="Kata sandi saat ini" type="password" reveal :reveal-icon="asset('images/admin-v2/ops-password-eye.svg')" :leading-icon="asset('images/admin-v2/ops-password-current.svg')" required autocomplete="current-password" />
                <x-explore.auth-field name="password" label="Kata sandi baru" type="password" reveal :reveal-icon="asset('images/admin-v2/ops-password-eye.svg')" :leading-icon="asset('images/admin-v2/ops-password-new.svg')" required autocomplete="new-password" hint="Minimal 12 karakter, maksimal 72 byte." />
                <x-explore.auth-field name="password_confirmation" label="Konfirmasi kata sandi baru" type="password" reveal :reveal-icon="asset('images/admin-v2/ops-password-eye.svg')" :leading-icon="asset('images/admin-v2/ops-password-confirm.svg')" required autocomplete="new-password" />
                <div class="es-admin-actions"><x-explore.button type="submit">Perbarui Kata Sandi</x-explore.button></div>
                <p class="es-ops-session-note">Perubahan kata sandi mempertahankan sesi ini. Sesi lain dan perangkat yang diingat perlu masuk kembali.</p>
            </form>
        </section>
    </div>
@endsection
