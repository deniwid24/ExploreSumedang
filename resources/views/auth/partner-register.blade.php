<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registrasi Mitra Usaha | Explore Sumedang</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/explore-partner-register.css', 'resources/js/explore-partner-register.js'])
</head>
<body class="partner-register">
    <div class="partner-register__shell">
        <header class="partner-register__header">
            <a class="partner-register__back" href="{{ route('home') }}" aria-label="Kembali ke beranda">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 12H3m8-8-8 8 8 8"/>
                </svg>
            </a>

            <span class="partner-register__wordmark">Explore Sumedang</span>
        </header>

        <main aria-labelledby="partner-register-title">
            <div class="partner-register__intro">
                <h1 id="partner-register-title">Registrasi Mitra Usaha</h1>
                <p>Kembangkan potensi UMKM &amp; pariwisata Sumedang bersama kami.</p>
            </div>

            @if(session('partner_application_submitted'))
                <p class="partner-register__notice" role="status">Pengajuan diterima dan menunggu peninjauan.</p>
            @endif

            @if($errors->any())
                <p class="partner-register__notice partner-register__notice--error" role="alert">Periksa kembali kolom yang ditandai.</p>
            @endif

            <form class="partner-register__form" method="POST" action="{{ route('partner-applications.store') }}">
                @csrf
                <input type="hidden" name="terms_version" value="{{ $termsVersion }}">

                <section class="partner-register__card" aria-labelledby="partner-owner-title">
                    <h2 id="partner-owner-title">Data Pemilik</h2>
                    <div class="partner-register__fields">
                        @guest('web')
                            <x-explore.auth-field name="name" label="Nama" placeholder="Nama"
                                class="partner-register__control" autocomplete="name" maxlength="255"
                                :value="is_string(old('name')) ? old('name') : null" required />
                        @endguest

                        <x-explore.auth-field name="owner_whatsapp" label="Nomor WhatsApp" placeholder="No. Whatsapp"
                            class="partner-register__control" type="tel" inputmode="tel" autocomplete="tel" maxlength="40" required />

                        @guest('web')
                            <x-explore.auth-field name="email" label="Email" placeholder="Email"
                                class="partner-register__control" type="email" autocomplete="email" maxlength="255"
                                :value="is_string(old('email')) ? old('email') : null" required />
                        @endguest
                    </div>
                </section>

                <section class="partner-register__card" aria-labelledby="partner-business-title">
                    <h2 id="partner-business-title">Data Usaha</h2>
                    <div class="partner-register__fields">
                        <x-explore.auth-field name="business_name" label="Nama Usaha" placeholder="Nama Usaha"
                            class="partner-register__control" maxlength="150" required />

                        <div>
                            <label for="category_id">Kategori</label>
                            <div class="partner-register__select">
                                @php($previousCategory = old('category_id'))
                                <select class="partner-register__control" id="category_id" name="category_id" required
                                    @error('category_id') aria-invalid="true" aria-describedby="category_id-error" @enderror>
                                    <option value="">Kategori</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" @selected((is_string($previousCategory) || is_int($previousCategory)) && (string) $previousCategory === (string) $category->id)>{{ $category->name }}</option>
                                    @endforeach
                                </select>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m3 8 9 9 9-9"/>
                                </svg>
                            </div>
                            @error('category_id')
                                <p id="category_id-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="business_address">Alamat Usaha</label>
                            <textarea class="partner-register__control partner-register__address" id="business_address" name="business_address"
                                placeholder="Alamat" autocomplete="section-usaha street-address" maxlength="1000" required
                                @error('business_address') aria-invalid="true" aria-describedby="business_address-error" @enderror></textarea>
                            @error('business_address')
                                <p id="business_address-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </section>

                @guest('web')
                    <div class="partner-register__passwords" role="group" aria-label="Kata sandi akun">
                        <x-explore.auth-field name="password" label="Kata Sandi Baru" placeholder="Kata Sandi Baru"
                            class="partner-register__control" type="password" autocomplete="new-password" minlength="12" required />

                        <div class="partner-register__confirmation">
                            <x-explore.auth-field name="password_confirmation" label="Konfirmasi Kata Sandi" placeholder="Konfirmasi"
                                class="partner-register__control" type="password" autocomplete="new-password" required />
                            <button class="partner-register__password-toggle" type="button" aria-controls="password_confirmation"
                                aria-label="Tampilkan konfirmasi kata sandi" aria-pressed="false" hidden data-partner-password-toggle>
                                <svg class="partner-register__eye--hidden" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 3l18 18M9.9 5.2A10 10 0 0 1 12 5c5.5 0 9.5 5 10 7a12 12 0 0 1-2.4 3.7M6.2 6.8C4 8.3 2.3 10.4 2 12c.5 2 4.5 7 10 7a10 10 0 0 0 4.5-1.1M10 10a2.8 2.8 0 0 0 4 4"/>
                                </svg>
                                <svg class="partner-register__eye--visible" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12c.5-2 4.5-7 10-7s9.5 5 10 7c-.5 2-4.5 7-10 7S2.5 14 2 12Z"/>
                                    <circle cx="12" cy="12" r="2.8"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                @endguest

                <div class="partner-register__terms">
                    @php($hasTermsErrors = $errors->hasAny(['terms_accepted', 'terms_version']))
                    <div class="partner-register__terms-row">
                        <label class="partner-register__terms-check">
                            <input type="checkbox" name="terms_accepted" value="1" required{!! $hasTermsErrors ? ' aria-invalid="true" aria-describedby="partner-terms-errors"' : '' !!}>
                            <span class="partner-register__sr-only">Saya menyetujui syarat dan ketentuan</span>
                        </label>
                        @if($termsUrl !== null)
                            <a href="{{ $termsUrl }}" target="_blank" rel="noopener noreferrer">Syarat &amp; Ketentuan Berlaku</a>
                        @else
                            <span>Syarat &amp; Ketentuan Berlaku</span>
                        @endif
                    </div>
                    @if($hasTermsErrors)
                        <div id="partner-terms-errors">
                            @error('terms_accepted')
                                <p class="partner-register__error">{{ $message }}</p>
                            @enderror
                            @error('terms_version')
                                <p class="partner-register__error">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif
                </div>

                <button class="partner-register__submit" type="submit">Daftar Mitra Sekarang</button>
            </form>

            @guest('web')
                <p class="partner-register__sign-in">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
            @endguest
        </main>
    </div>
</body>
</html>
