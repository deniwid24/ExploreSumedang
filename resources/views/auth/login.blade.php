@extends('layouts.public')
@section('title', 'Masuk')

@section('content')
    <div class="explore-container py-10 sm:py-16">
        <section class="mx-auto max-w-lg rounded-3xl border border-primary/15 bg-white p-6 shadow-sm sm:p-10" aria-labelledby="login-title">
            <h1 id="login-title" class="text-3xl font-semibold tracking-tight text-primary">Masuk ke akun</h1>

            @if($errors->any())
                <p role="alert" class="mt-5 rounded-xl border border-red-700/25 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->first() }}</p>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="mt-7 space-y-5">
                @csrf
                <x-explore.auth-field name="email" label="Email" type="email" :value="is_string(old('email')) ? old('email') : null" autocomplete="username" maxlength="255" required />
                <x-explore.auth-field name="password" label="Kata sandi" type="password" autocomplete="current-password" required />
                <div>
                    <label class="flex w-fit items-center gap-3 py-2 text-sm">
                        <input type="checkbox" name="remember" value="1" class="size-5 accent-primary" @checked(old('remember') === '1') @error('remember') aria-invalid="true" aria-describedby="remember-error" @enderror>
                        Tetap masuk
                    </label>
                    @error('remember')<p id="remember-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <button class="w-full rounded-xl bg-primary px-5 py-3 font-semibold text-white hover:bg-ink" type="submit">Masuk</button>
            </form>
            <p class="mt-6 text-sm text-ink/75">Belum punya akun? <a href="{{ route('register') }}" class="font-semibold text-primary underline underline-offset-4">Daftar</a></p>
        </section>
    </div>
@endsection
