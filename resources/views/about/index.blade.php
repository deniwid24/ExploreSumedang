@extends('layouts.public-v2')

@section('title', 'Tentang ExploreSumedang')

@push('page-styles')
    <link rel="stylesheet" href="{{ asset('css/es-311.css') }}">
@endpush
@section('content')
    @php
        $missions = [
            'Memperkenalkan destinasi wisata alam, sejarah, dan budaya Sumedang.',
            'Membantu pengunjung menemukan kuliner, oleh-oleh, dan kerajinan lokal.',
            'Mendukung promosi usaha lokal melalui katalog publik.',
            'Memudahkan pengunjung menemukan lokasi, rute, dan informasi kunjungan yang tersedia.',
        ];
        $contacts = [
            'email' => 'Surat elektronik',
            'instagram' => 'Instagram',
            'whatsapp' => 'WhatsApp',
            'address' => 'Alamat pengelola',
        ];
    @endphp

    <div class="es-container es-public-page es-about">
        <header class="es-about__hero">
            <span class="es-about__identity-label">
                <img src="{{ asset('images/about-v2/identity.svg') }}" alt="">
                Proyek independen kelompok mahasiswa
            </span>
            <h1>Mengenal Explore <br class="es-about__title-break">Sumedang</h1>
            <p>Jembatan digital eksplorasi keindahan alam, kekayaan budaya, kelezatan kuliner, dan potensi UMKM Tatar Priangan.</p>
        </header>

        <section class="es-card es-about__profile" aria-labelledby="about-profile">
            <h2 id="about-profile" class="es-about__section-label">
                <span><img src="{{ asset('images/about-v2/profile.svg') }}" alt=""></span>Tentang Platform
            </h2>
            <p><strong>ExploreSumedang</strong> adalah katalog digital untuk warga dan wisatawan yang ingin mengenal potensi Sumedang. Pengunjung dapat menjelajahi <a href="{{ route('wisata.index') }}">destinasi wisata</a> dan melihat informasi kunjungan yang tersedia. <a href="{{ route('kategori.index') }}">Direktori potensi lokal</a> memuat pilihan kuliner khas, oleh-oleh, dan kerajinan dari berbagai wilayah di Sumedang.</p>
        </section>

        <div class="es-about__values">
            <section class="es-card es-about__vision" aria-labelledby="about-vision">
                <h2 id="about-vision">
                    <img src="{{ asset('images/about-v2/vision.svg') }}" alt="">Visi Utama
                </h2>
                <p>Memudahkan masyarakat mengenal wisata dan potensi ekonomi kreatif Sumedang melalui informasi lokal yang mudah ditemukan dan digunakan.</p>
            </section>
            <section class="es-card es-about__mission" aria-labelledby="about-mission">
                <h2 id="about-mission">
                    <img src="{{ asset('images/about-v2/mission.svg') }}" alt="">Misi Strategis
                </h2>
                <ul class="es-about__missions">
                    @foreach($missions as $mission)
                        <li>
                            <span><img src="{{ asset('images/about-v2/check.svg') }}" alt=""></span>{{ $mission }}
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        <section class="es-card es-about__bino" aria-labelledby="about-bino">
            <img class="es-about__mascot" src="{{ asset('images/bino-ai/bino-ai.png') }}" width="64" height="64" alt="Bino AI">
            <div>
                <h2 id="about-bino">Dipandu Bino AI</h2>
                <p>Jelajahi pilihan dari katalog. Layanan percakapan sedang disiapkan.</p>
                <a href="{{ route('bino-ai.index') }}">
                    Kenali Bino AI <img src="{{ asset('images/about-v2/arrow.svg') }}" alt="">
                </a>
            </div>
        </section>

        <section class="es-card es-about__contact" aria-labelledby="about-contact">
            <h2 id="about-contact" class="es-about__contact-heading">
                <img src="{{ asset('images/about-v2/contact.svg') }}" alt="">Hubungi &amp; Pengaduan Kami
            </h2>
            <dl class="es-about__contacts">
                @foreach($contacts as $icon => $label)
                    <div>
                        <dt>
                            <span><img src="{{ asset('images/about-v2/'.$icon.'.svg') }}" alt=""></span>{{ $label }}
                        </dt>
                        <dd dir="auto">
                            @if(!empty($contactLinks[$icon]))
                                <a href="{{ $contactLinks[$icon] }}" rel="noreferrer">{{ $publicContact[$icon] }}</a>
                            @else
                                {{ $publicContact[$icon] ?? 'Informasi sedang disiapkan' }}
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>

            <p class="es-about__contact-note">Pengaduan tersimpan secara privat. Admin dapat menindaklanjuti melalui email atau WhatsApp yang Anda berikan. Jangan sertakan kata sandi atau kode verifikasi.</p>
            @if(session('complaint_status'))
                <p class="es-about__complaint-feedback" data-about-complaint-feedback role="status" aria-live="polite">{{ session('complaint_status') }}</p>
            @else
                <p class="es-about__complaint-feedback" data-about-complaint-feedback role="status" aria-live="polite" hidden></p>
            @endif

            <details class="es-about__complaint" @if($errors->any()) open @endif>
                <summary class="es-button es-about__complaint-button">
                    <img src="{{ asset('images/about-v2/complaint.svg') }}" alt="">Kirim Pengaduan
                    <span aria-hidden="true">⌄</span>
                </summary>
                <form action="{{ route('about.complaints.store') }}" method="post" class="es-about__complaint-form" data-about-complaint-form>
                    @csrf
                    <p class="es-about__complaint-intro">Isi informasi berikut agar masukan Anda dapat dipahami. Data tidak ditampilkan untuk umum.</p>

                    <label class="es-about__field" for="about-full-name">
                        Nama lengkap
                        <input id="about-full-name" name="full_name" type="text" maxlength="120" autocomplete="name" required
                            value="{{ old('full_name') }}" aria-describedby="about-full-name-error">
                        <span id="about-full-name-error" class="es-about__field-error" data-about-error="full_name">
                            @error('full_name', 'visitorComplaint'){{ $message }}@enderror
                        </span>
                    </label>

                    <label class="es-about__field" for="about-contact-input">
                        Email atau nomor WhatsApp
                        <input id="about-contact-input" name="contact" type="text" maxlength="254" autocomplete="off" required
                            value="{{ old('contact') }}" aria-describedby="about-contact-error">
                        <span id="about-contact-error" class="es-about__field-error" data-about-error="contact">
                            @error('contact', 'visitorComplaint'){{ $message }}@enderror
                        </span>
                    </label>

                    <label class="es-about__field" for="about-category">
                        Kategori pengaduan
                        <select id="about-category" name="category" required aria-describedby="about-category-error">
                            <option value="">Pilih kategori</option>
                            @foreach(\App\Models\VisitorComplaint::CATEGORIES as $value => $label)
                                <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <span id="about-category-error" class="es-about__field-error" data-about-error="category">
                            @error('category', 'visitorComplaint'){{ $message }}@enderror
                        </span>
                    </label>

                    <label class="es-about__field" for="about-subject">
                        Subjek pengaduan
                        <input id="about-subject" name="subject" type="text" maxlength="160" required
                            value="{{ old('subject') }}" aria-describedby="about-subject-error">
                        <span id="about-subject-error" class="es-about__field-error" data-about-error="subject">
                            @error('subject', 'visitorComplaint'){{ $message }}@enderror
                        </span>
                    </label>

                    <label class="es-about__field" for="about-message">
                        Isi pengaduan atau pesan
                        <textarea id="about-message" name="message" rows="5" minlength="10" maxlength="3000" required
                            aria-describedby="about-message-error">{{ old('message') }}</textarea>
                        <span id="about-message-error" class="es-about__field-error" data-about-error="message">
                            @error('message', 'visitorComplaint'){{ $message }}@enderror
                        </span>
                    </label>

                    <p class="es-about__form-status" data-about-form-status role="status" aria-live="polite"></p>
                    <div class="es-about__form-actions">
                        <button class="es-button es-button--secondary" type="reset" data-about-complaint-cancel>Batal</button>
                        <button class="es-button es-about__complaint-submit" type="submit" data-about-complaint-submit>
                            <span data-about-submit-label data-loading-label="Mengirim...">Kirim Pengaduan</span>
                        </button>
                    </div>
                </form>
            </details>
        </section>
    </div>
@endsection

@section('public-footer')
    <footer class="es-about-footer" id="tentang">
        <div class="es-container es-about-footer__content">
            <section aria-labelledby="about-partners">
                <h2 id="about-partners">Dukungan &amp; kemitraan</h2>
                <p>Informasi dukungan dan kemitraan resmi sedang disiapkan. ExploreSumedang tetap dapat dijelajahi melalui katalog yang tersedia.</p>
            </section>
            <p class="es-about-footer__copyright">© {{ date('Y') }} ExploreSumedang. Proyek independen kelompok mahasiswa.</p>
        </div>
    </footer>
@endsection
