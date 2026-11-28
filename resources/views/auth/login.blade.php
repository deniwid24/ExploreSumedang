@extends('layouts.auth')
@section('title', 'Masuk')
@section('heading', 'Masuk ke akun')
@section('back-url', route('home'))
@section('back-label', 'Kembali ke beranda')

@section('content')
    @if($errors->any())
        <x-explore.alert tone="danger">{{ $errors->first() }}</x-explore.alert>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="es-form">
        @csrf
        <x-explore.auth-field name="email" label="Email" type="email" :value="is_string(old('email')) ? old('email') : null" autocomplete="username" maxlength="255" required />
        <x-explore.auth-field name="password" label="Kata sandi" type="password" autocomplete="current-password" :reveal="true" required />
        <x-explore.auth-field name="remember" label="Tetap masuk" type="checkbox" :checked="old('remember') === '1'" />
        <x-explore.button type="submit">Masuk</x-explore.button>
    </form>
    <p>Belum punya akun? <a href="{{ route('register') }}">Daftar</a></p>
@endsection
