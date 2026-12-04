@extends('layouts.auth')

@section('title', 'Daftar Mitra')
@section('auth-screen', 'register')

@section('content')
    <div class="es-auth-register__intro">
        <h1 id="es-auth-title">Daftar Mitra</h1>
    </div>

    <x-explore.card class="es-service-stack" aria-labelledby="registration-closed-title">
        <x-explore.heading id="registration-closed-title" title="Pendaftaran mitra belum dibuka."
            description="Pengajuan baru belum dapat dikirim. Jika sudah mengajukan, buka akun untuk melanjutkan verifikasi email atau melihat status pengajuan." />
        <div class="es-service-actions">
            @auth('web')
                <a class="es-button es-button--primary" href="{{ route('account') }}">Buka akun saya</a>
            @else
                <a class="es-button es-button--primary" href="{{ route('login') }}">Masuk ke akun</a>
            @endauth
        </div>
    </x-explore.card>

    <nav class="es-service-links" aria-label="Informasi pendaftaran">
        <a href="{{ route('legal.partner-terms') }}">Syarat dan Ketentuan Mitra</a>
        <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a>
    </nav>
@endsection
