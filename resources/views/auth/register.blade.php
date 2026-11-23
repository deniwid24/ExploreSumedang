@extends('layouts.public')
@section('title', 'Daftar')

@section('content')
    <div class="explore-container py-10 sm:py-16">
        <section class="mx-auto max-w-lg rounded-3xl border border-primary/15 bg-white p-6 shadow-sm sm:p-10" aria-labelledby="register-title">
            <h1 id="register-title" class="text-3xl font-semibold tracking-tight text-primary">Buat akun</h1>

            @if($errors->any())
                <p role="alert" class="mt-5 rounded-xl border border-red-700/25 bg-red-50 px-4 py-3 text-sm text-red-800">Periksa kembali kolom yang ditandai.</p>
            @endif

            <form method="POST" action="{{ route('register.store') }}" class="mt-7 space-y-5">
                @csrf
                <x-explore.auth-field name="name" label="Nama lengkap" :value="is_string(old('name')) ? old('name') : null" autocomplete="name" maxlength="255" required />
                <x-explore.auth-field name="email" label="Email" type="email" :value="is_string(old('email')) ? old('email') : null" autocomplete="email" maxlength="255" required />
                <x-explore.auth-field name="password" label="Kata sandi" type="password" autocomplete="new-password" hint="Gunakan minimal 12 karakter dan maksimal 72 byte." required />
                <x-explore.auth-field name="password_confirmation" label="Konfirmasi kata sandi" type="password" autocomplete="new-password" required />
                <button class="w-full rounded-xl bg-primary px-5 py-3 font-semibold text-white hover:bg-ink" type="submit">Daftar</button>
            </form>
            <p class="mt-6 text-sm text-ink/75">Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-primary underline underline-offset-4">Masuk</a></p>
        </section>
    </div>
@endsection
