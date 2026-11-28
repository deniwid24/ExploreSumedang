@extends('layouts.public-v2')

@section('title', 'Tentang ExploreSumedang')
@section('back-url', route('home'))
@section('back-label', 'Kembali ke beranda')

@section('content')
    @php($isPreview = app()->environment(['local', 'testing']) && request()->query('preview') === 'figma')

    <div class="es-container es-public-page es-about">
        <header class="es-about__hero">
            <h1>Tentang ExploreSumedang</h1>
            <p>Platform independen karya kelompok mahasiswa untuk menjelajahi wisata dan menemukan usaha lokal di Sumedang.</p>
        </header>

        <section class="es-card es-section-stack" aria-labelledby="about-profile">
            <h2 id="about-profile">Mengenal Platform</h2>
            <p>ExploreSumedang membantu warga dan wisatawan menemukan destinasi wisata, kuliner, oleh-oleh, dan kerajinan. Katalog memuat informasi yang dapat dipublikasikan oleh pengelola proyek.</p>
        </section>

        <div class="es-about__values">
            <section class="es-card es-section-stack" aria-labelledby="about-vision">
                <h2 id="about-vision">Visi</h2>
                <p>Memudahkan masyarakat mengenal potensi Sumedang melalui informasi lokal yang mudah ditemukan dan digunakan.</p>
            </section>
            <section class="es-card es-section-stack" aria-labelledby="about-mission">
                <h2 id="about-mission">Misi</h2>
                <ul class="es-about__missions">
                    <li>Memperkenalkan destinasi wisata dan kuliner khas Sumedang.</li>
                    <li>Membantu pengunjung menemukan oleh-oleh dan kerajinan lokal.</li>
                    <li>Mendukung promosi usaha lokal melalui katalog publik.</li>
                </ul>
            </section>
        </div>

        <section class="es-card es-section-stack" aria-labelledby="about-services">
            <h2 id="about-services">Layanan Kami</h2>
            <ul class="es-about__services">
                <li>
                    <a class="es-button es-button--secondary" href="{{ route('kategori.index') }}">Direktori potensi lokal</a>
                    <p>Telusuri kategori dan temukan wisata atau usaha yang sudah tayang.</p>
                </li>
                <li>
                    <a class="es-button es-button--secondary" href="{{ route('wisata.index') }}">Informasi kunjungan</a>
                    <p>Lihat jadwal, tiket, dan tautan peta pada detail wisata jika informasinya tersedia.</p>
                </li>
            </ul>
        </section>

        <section class="es-card es-about__bino" aria-labelledby="about-bino">
            <img src="{{ asset('images/bino-ai/mascot.webp') }}" width="80" height="80" alt="">
            <div class="es-section-stack">
                <h2 id="about-bino">Kenali Bino AI</h2>
                <p>Lihat antarmuka pemandu digital ExploreSumedang. Layanan percakapan sedang disiapkan.</p>
                <a class="es-button es-button--primary" href="{{ route('bino-ai.index') }}">Buka Bino AI</a>
            </div>
        </section>

        <section class="es-card es-section-stack" aria-labelledby="about-contact">
            <h2 id="about-contact">Kontak Kami</h2>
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
    </div>
@endsection
