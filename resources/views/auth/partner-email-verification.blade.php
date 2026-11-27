<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi email | ExploreSumedang</title>
</head>
<body>
    <main>
        <h1>Verifikasi email</h1>
        <p>Pengajuan mitra Anda masih menunggu peninjauan.</p>

        @if (session('partner_email_notice'))
            <p role="status">{{ session('partner_email_notice') }}</p>
        @endif

        @error('otp')
            <p role="alert">{{ $message }}</p>
        @enderror

        @if ($canVerify)
            <form action="{{ route('partner-email-verification.store') }}" method="post">
                @csrf
                <label for="otp">Kode verifikasi enam digit</label>
                <input id="otp" name="otp" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required>
                <button type="submit">Verifikasi</button>
            </form>
        @else
            <p>Kirim kode baru untuk memverifikasi email akun Anda.</p>
        @endif

        @if ($resendAfter > 0)
            <p>Tunggu {{ $resendAfter }} detik sebelum meminta kode baru.</p>
        @endif

        <form action="{{ route('partner-email-verification.resend') }}" method="post">
            @csrf
            <button type="submit">Kirim kode baru</button>
        </form>

        <p><a href="{{ route('dashboard') }}">Kembali ke dashboard</a></p>
    </main>
</body>
</html>
