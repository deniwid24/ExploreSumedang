@extends('layouts.auth')

@section('title', 'Daftar')
@section('auth-screen', 'register')

@section('content')
    <div class="es-auth-register__intro">
        <h1 id="es-auth-title">Buat akun</h1>
    </div>

    @if($errors->any())
        <x-explore.alert tone="danger">Periksa kembali kolom yang ditandai.</x-explore.alert>
    @endif

    <form class="es-auth-register__form" method="POST" action="{{ route('register.store') }}" data-es-auth-form>
        @csrf

        <div class="es-auth-register__group">
            <x-explore.auth-field name="name" label="Nama lengkap" :value="is_string(old('name')) ? old('name') : null"
                autocomplete="name" maxlength="255" required />
            <x-explore.auth-field name="email" label="Email" type="email" :value="is_string(old('email')) ? old('email') : null"
                autocomplete="email" maxlength="255" required />
        </div>
        <div class="es-auth-register__group">
            <x-explore.auth-field name="password" label="Kata sandi" type="password" autocomplete="new-password"
                hint="Gunakan minimal 12 karakter dan maksimal 72 byte." :reveal-icon="asset('images/auth-v2/register-eye.svg')" reveal required />
            <x-explore.auth-field name="password_confirmation" label="Konfirmasi kata sandi" type="password" autocomplete="new-password"
                :reveal-icon="asset('images/auth-v2/register-eye.svg')" reveal required />
        </div>

        <x-explore.button class="es-auth-page__action mt-5" type="submit" data-es-auth-submit data-loading-label="Membuat akun…">
            <span data-es-submit-label>Daftar</span>
        </x-explore.button>
    </form>

    <p class="es-auth-register__footer">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
@endsection
