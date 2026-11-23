<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registrasi Mitra Usaha</title>
</head>
<body>
    <main>
        <h1>Registrasi Mitra Usaha</h1>

        @if(session('partner_application_submitted'))
            <p role="status">Pengajuan diterima dan menunggu peninjauan.</p>
        @endif

        @if($errors->any())
            <ul role="alert">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <form method="POST" action="{{ route('partner-applications.store') }}">
            @csrf
            <input type="hidden" name="terms_version" value="{{ $termsVersion }}">

            <fieldset>
                <legend>Data Pemilik</legend>
                @guest('web')
                    <label>Nama <input name="name" autocomplete="name" maxlength="255" required value="{{ is_string(old('name')) ? old('name') : '' }}"></label>
                    <label>Email <input name="email" type="email" autocomplete="email" maxlength="255" required value="{{ is_string(old('email')) ? old('email') : '' }}"></label>
                @endguest
                <label>Nomor WhatsApp <input name="owner_whatsapp" type="tel" autocomplete="tel" maxlength="40" required></label>
            </fieldset>

            <fieldset>
                <legend>Data Usaha</legend>
                <label>Nama Usaha <input name="business_name" maxlength="150" required></label>
                <label>Kategori
                    <select name="category_id" required>
                        <option value="">Pilih kategori usaha</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Alamat <textarea name="business_address" maxlength="1000" required></textarea></label>
            </fieldset>

            @guest('web')
                <label>Kata Sandi Baru <input name="password" type="password" autocomplete="new-password" minlength="12" required></label>
                <label>Konfirmasi Kata Sandi <input name="password_confirmation" type="password" autocomplete="new-password" required></label>
            @endguest

            <p>
                <label><input type="checkbox" name="terms_accepted" value="1" required> Saya menyetujui syarat dan ketentuan.</label>
                <a href="{{ $termsUrl }}" target="_blank" rel="noopener noreferrer">Baca syarat dan ketentuan</a>
            </p>
            <button type="submit">Daftar Mitra Sekarang</button>
        </form>

        @guest('web')
            <p>Sudah punya akun? <a href="{{ route('login') }}">Masuk</a>, lalu buka kembali formulir ini.</p>
        @endguest
    </main>
</body>
</html>
