@extends('layouts.auth')

@section('title', $reset ? 'Atur Ulang Kata Sandi' : 'Lupa Kata Sandi')
@section('auth-screen', 'mitra')

@section('content')
    <div class="es-auth-login__intro">
        <h1 id="es-auth-title">{{ $reset ? 'Buat Kata Sandi Baru' : 'Lupa Kata Sandi?' }}</h1>
        <p>{{ $reset ? 'Setelah disimpan, masuk kembali dengan kata sandi baru.' : 'Masukkan email akun Anda untuk menerima tautan pemulihan.' }}</p>
    </div>
    <form class="es-auth-login__panel" method="POST" action="{{ route($reset ? 'password.update' : 'password.email', [], false) }}" data-es-auth-form>
        @csrf
        @if($reset)
            <input type="hidden" name="reset_key" value="{{ $key }}" data-reset-key>
            <x-explore.alert tone="warning" data-missing-key hidden>Tautan tidak lengkap. Buka tautan terbaru dari email atau minta tautan baru.</x-explore.alert>
            @if($problem)
                <x-explore.alert tone="danger">{{ $problem }}</x-explore.alert>
            @endif
            <noscript>Aktifkan JavaScript dan buka kembali tautan dari email Anda.</noscript>
            <x-explore.auth-field name="password" type="password" label="Kata Sandi Baru" autocomplete="new-password"
                hint="Minimal 12 karakter dan maksimal 72 byte." minlength="12" maxlength="72" required reveal />
            <x-explore.auth-field name="password_confirmation" type="password" label="Konfirmasi Kata Sandi Baru"
                autocomplete="new-password" minlength="12" maxlength="72" required reveal />
        @else
            @if(session('recovery_requested'))
                <x-explore.alert tone="success">Jika email cocok dengan akun yang dapat dipulihkan, tautan akan dikirim. Periksa juga folder spam. Tautan berlaku 15 menit dan hanya bisa digunakan sekali.</x-explore.alert>
            @endif
            @error('link')
                <x-explore.alert tone="danger">{{ $message }}</x-explore.alert>
            @enderror
            <x-explore.auth-field name="email" type="email" label="Email" placeholder="nama@domain.com"
                autocomplete="email" maxlength="255" required />
        @endif

        <x-explore.button class="es-auth-page__action" type="submit" :disabled="$reset" data-es-auth-submit data-loading-label="Memproses…">
            <span data-es-submit-label>{{ $reset ? 'Simpan Kata Sandi Baru' : 'Kirim Tautan Pemulihan' }}</span>
        </x-explore.button>
        <div class="es-auth-login__registration">
            @if($reset)
                <p><a href="{{ route('password.request') }}">Minta tautan baru</a></p>
            @endif
            <p><a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
        </div>
    </form>
    @if($reset)
        @push('page-scripts')
            <script src="{{ asset('js/password-recovery.js') }}" defer></script>
        @endpush
    @endif
@endsection
