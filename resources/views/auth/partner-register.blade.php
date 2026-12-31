@extends('layouts.auth')

@section('title', 'Registrasi Mitra Usaha')
@section('auth-screen', 'register')

@section('content')
    <div class="es-auth-register__intro">
        <span class="es-auth-register__badge"><img src="{{ asset('images/auth-v2/register-shop.svg') }}" alt="">Kemitraan</span>
        <h1 id="es-auth-title">Daftar Mitra</h1>
        <p>Kembangkan potensi usaha Anda bersama Explore Sumedang.</p>
    </div>

    @if(session('partner_application_submitted'))
        <x-explore.alert tone="success">Pengajuan diterima dan menunggu peninjauan.</x-explore.alert>
    @endif
    @if($errors->any())
        <x-explore.alert tone="danger">Periksa kembali kolom yang ditandai.</x-explore.alert>
    @endif

    <form class="es-auth-register__form" method="POST" action="{{ route('partner-applications.store') }}" data-es-auth-form>
        @csrf
        <input type="hidden" name="terms_version" value="{{ $termsVersion }}">

        <section class="es-auth-register__group" aria-labelledby="partner-owner-title">
            <h2 id="partner-owner-title"><img src="{{ asset('images/auth-v2/register-owner.svg') }}" alt="">Data Pemilik</h2>
            @guest('web')
                <x-explore.auth-field name="name" label="Nama Lengkap" placeholder="Contoh: Raden Asep Permana"
                    autocomplete="name" maxlength="255" :value="is_string(old('name')) ? old('name') : null" required />
            @endguest
            <x-explore.auth-field name="owner_whatsapp" label="Nomor WhatsApp" type="tel" inputmode="tel"
                prefix="+62" placeholder="812-3456-7890" autocomplete="tel" maxlength="40" required />
            @guest('web')
                <x-explore.auth-field name="email" label="Email" type="email" placeholder="pemilik@usaha.com"
                    autocomplete="email" maxlength="255" :value="is_string(old('email')) ? old('email') : null" required />
            @endguest
        </section>

        <section class="es-auth-register__group" aria-labelledby="partner-business-title">
            <h2 id="partner-business-title"><img src="{{ asset('images/auth-v2/register-business.svg') }}" alt="">Data Usaha</h2>
            <x-explore.auth-field name="business_name" label="Nama Usaha / Merk" placeholder="Contoh: Tahu Bungkeng Asli"
                maxlength="150" required />
            <x-explore.auth-field name="category_id" label="Kategori Usaha" control="select"
                :hint="$categories->contains('name', 'Wisata') ? 'Pilih Wisata untuk menawarkan tiket, paket kunjungan atau wahana. Profil ditayangkan setelah diterbitkan admin.' : null"
                placeholder-option="Pilih kategori usaha..." :options="$categories->pluck('name', 'id')->all()"
                :value="is_scalar(old('category_id')) ? old('category_id') : null"
                :trailing-icon="asset('images/auth-v2/register-select.svg')" required />
            <x-explore.auth-field name="business_address" label="Alamat Usaha" control="textarea"
                placeholder="Jalan, No., Desa/Kelurahan, Kecamatan" autocomplete="section-usaha street-address" maxlength="1000" required />
        </section>

        @guest('web')
            <section class="es-auth-register__group" aria-labelledby="partner-security-title">
                <h2 id="partner-security-title"><img src="{{ asset('images/auth-v2/register-lock.svg') }}" alt="">Keamanan Akun</h2>
                <x-explore.auth-field name="password" label="Kata Sandi" type="password" placeholder="Minimal 12 karakter"
                    autocomplete="new-password" minlength="12" :reveal-icon="asset('images/auth-v2/register-eye.svg')" reveal required />
                <x-explore.auth-field name="password_confirmation" label="Konfirmasi Kata Sandi" type="password"
                    placeholder="Ulangi kata sandi" autocomplete="new-password" minlength="12"
                    :reveal-icon="asset('images/auth-v2/register-eye.svg')" reveal required />
            </section>
        @endguest

        @php($hasTermsErrors = $errors->hasAny(['terms_accepted', 'terms_version']))
        <div class="es-auth-register__terms">
            <label class="es-auth-register__terms-check">
                <input class="es-checkbox" type="checkbox" name="terms_accepted" value="1" required aria-labelledby="partner-terms-label"
                    @if($hasTermsErrors) aria-invalid="true" aria-describedby="partner-terms-errors" @endif>
            </label>
            <p id="partner-terms-label">
                Saya menyetujui <a href="{{ $termsUrl }}" target="_blank" rel="noopener noreferrer">Syarat dan Ketentuan Mitra</a> ExploreSumedang.
            </p>
        </div>
        @if($hasTermsErrors)
            <div id="partner-terms-errors">
                @error('terms_accepted')<x-explore.validation-error>{{ $message }}</x-explore.validation-error>@enderror
                @error('terms_version')<x-explore.validation-error>{{ $message }}</x-explore.validation-error>@enderror
            </div>
        @endif

        <x-explore.button class="es-auth-page__action" type="submit" data-es-auth-submit data-loading-label="Mengirim pengajuan…">
            <img src="{{ asset('images/auth-v2/register-submit.svg') }}" alt=""><span data-es-submit-label>Daftar Mitra</span>
        </x-explore.button>
        <p class="es-auth-register__notice">
            <img src="{{ asset('images/auth-v2/register-info.svg') }}" alt="">
            <span>Email terverifikasi diperlukan agar pengajuan dapat disetujui.</span>
        </p>
    </form>

    <nav class="es-service-links" aria-label="Informasi pendaftaran">
        <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener noreferrer">Kebijakan Privasi</a>
    </nav>
    @guest('web')
        <p class="es-auth-register__footer">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
    @endguest
@endsection
