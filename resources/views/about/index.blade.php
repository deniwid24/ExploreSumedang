@extends('layouts.public-v2')

@section('title', 'Tentang ExploreSumedang')

@section('content')
    @php($isPreview = app()->environment(['local', 'testing']) && request()->query('preview') === 'figma')

    <div class="es-container es-public-page es-about">
        <header class="es-about__hero">
            <span class="es-about__identity-label">Proyek independen kelompok mahasiswa</span>
            <h1>Mengenal ExploreSumedang</h1>
            <p>Jelajahi keindahan alam, keragaman budaya, kuliner, dan usaha lokal di Sumedang.</p>
        </header>

        <section class="es-card es-section-stack" aria-labelledby="about-profile">
            <h2 id="about-profile" class="es-about__section-label"><x-explore.figma-icon name="about" />Mengenal Platform</h2>
            <p><strong>ExploreSumedang</strong> membantu warga dan wisatawan menemukan destinasi wisata, kuliner, oleh-oleh, dan kerajinan. Katalog memuat informasi yang dapat dipublikasikan oleh pengelola proyek.</p>
        </section>

        <div class="es-about__values">
            <section class="es-card es-section-stack es-about__vision" aria-labelledby="about-vision">
                <h2 id="about-vision">Visi</h2>
                <p>Memudahkan masyarakat mengenal potensi Sumedang melalui informasi lokal yang mudah ditemukan dan digunakan.</p>
            </section>
            <section class="es-card es-section-stack" aria-labelledby="about-mission">
                <h2 id="about-mission">Misi</h2>
                <ul class="es-about__missions">
                    <li><span aria-hidden="true">✓</span><span>Memperkenalkan destinasi wisata dan kuliner khas Sumedang.</span></li>
                    <li><span aria-hidden="true">✓</span><span>Membantu pengunjung menemukan oleh-oleh dan kerajinan lokal.</span></li>
                    <li><span aria-hidden="true">✓</span><span>Mendukung promosi usaha lokal melalui katalog publik.</span></li>
                </ul>
            </section>
        </div>

        <section class="es-card es-about__bino es-reference-guide" aria-labelledby="about-bino">
            <img src="{{ asset('images/bino-ai/mascot.webp') }}" width="80" height="80" alt="">
            <div class="es-section-stack">
                <h2 id="about-bino">Kenali Bino AI</h2>
                <p>Lihat antarmuka pemandu digital ExploreSumedang. Layanan percakapan sedang disiapkan.</p>
                <a class="es-reference-link" href="{{ route('bino-ai.index') }}">Tanya Bino AI <span aria-hidden="true">›</span></a>
            </div>
        </section>

        <section class="es-card es-section-stack" aria-labelledby="about-contact">
            <h2 id="about-contact" class="es-about__contact-heading"><x-explore.figma-icon name="about" />Kontak Kami</h2>
            <p>Kontak publik belum tersedia.</p>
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
                    <x-explore.button type="button" disabled aria-describedby="about-complaint-status">Kirim pengaduan</x-explore.button>
                </section>
            @endif
        </section>

        <section class="es-card es-section-stack" aria-labelledby="about-services">
            <h2 id="about-services">Layanan Kami</h2>
            <ul class="es-about__services">
                <li>
                    <a class="es-reference-link" href="{{ route('kategori.index') }}">Direktori potensi lokal <span aria-hidden="true">›</span></a>
                    <p>Telusuri kategori dan temukan wisata atau usaha yang sudah tayang.</p>
                </li>
                <li>
                    <a class="es-reference-link" href="{{ route('wisata.index') }}">Informasi kunjungan <span aria-hidden="true">›</span></a>
                    <p>Lihat jadwal, tiket, dan tautan peta pada detail wisata jika informasinya tersedia.</p>
                </li>
            </ul>
        </section>
    </div>
@endsection
