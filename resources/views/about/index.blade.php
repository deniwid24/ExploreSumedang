@extends('layouts.public-v2')

@section('title', 'Tentang ExploreSumedang')

@section('content')
    @php
        $isPreview = app()->environment(['local', 'testing']) && request()->query('preview') === 'figma';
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
            <img class="es-about__mascot" src="{{ asset('images/about-v2/bino.png') }}" width="64" height="64" alt="">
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
                        <dd>Belum tersedia</dd>
                    </div>
                @endforeach
            </dl>

            <button class="es-button es-about__complaint-button" type="button" disabled aria-describedby="about-complaint-status">
                <img src="{{ asset('images/about-v2/complaint.svg') }}" alt="">Kirim pengaduan
            </button>
            <p id="about-complaint-status">Fitur pengaduan belum tersedia.</p>

            @if($isPreview)
                <section class="es-about__complaint es-section-stack" aria-labelledby="about-preview-title">
                    <h3 id="about-preview-title">Pratinjau formulir pengaduan</h3>
                    <fieldset disabled aria-describedby="about-complaint-status">
                        <label for="about-preview-name">Nama pelapor</label>
                        <input id="about-preview-name" type="text">
                        <label for="about-preview-contact">Kontak pelapor</label>
                        <input id="about-preview-contact" type="text">
                        <label for="about-preview-message">Isi pengaduan</label>
                        <textarea id="about-preview-message" rows="3"></textarea>
                    </fieldset>
                </section>
            @endif
        </section>
    </div>
@endsection

@section('public-footer')
    <footer class="es-about-footer" id="tentang">
        <div class="es-container es-about-footer__content">
            <section aria-labelledby="about-partners">
                <h2 id="about-partners">Dukungan &amp; kemitraan</h2>
                <p>Informasi kemitraan belum tersedia.</p>
            </section>
            <p>© {{ date('Y') }} ExploreSumedang. Proyek independen kelompok mahasiswa.</p>
        </div>
    </footer>
@endsection
