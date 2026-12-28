@extends('layouts.public-v2')

@inject('dailyFacts', 'App\DailyFacts')

@php
    $dailyFact ??= $dailyFacts->today();
@endphp

@section('title', 'Beranda')

@section('content')
    <div class="es-container es-catalog-page es-home-page">
        <x-explore.search-form compact original-icon catalog-route="kategori.index" prefix="beranda"
            search-label="Cari nama wisata atau usaha di rekomendasi" search-placeholder="Cari wisata, kuliner, kerajinan..."
            search-button="Cari rekomendasi" aria-label="Pencarian rekomendasi" />

        <x-explore.catalog-categories :items="$catalogCategories" compact />

        <section class="es-home-hero" aria-labelledby="beranda-title">
            <h1 id="beranda-title">Jelajahi Pesona Sumedang</h1>
            <p>Jelajahi keindahan alam Sumedang, kuliner khas, kerajinan lokal, dan oleh-oleh. Temukan tempat dan usaha yang sudah tayang di katalog ExploreSumedang.</p>
            <a class="es-button es-button--secondary" href="{{ route('bino-ai.index') }}">
                <x-explore.bino-mark :size="20" />
                <span>Tanya Bino AI</span>
                <x-explore.figma-icon name="hero-arrow" original />
            </a>
        </section>

        <section class="es-catalog-section" aria-labelledby="pilihan-title">
            <div class="es-catalog-heading">
                <div>
                    <h2 id="pilihan-title">Rekomendasi Pilihan</h2>
                    <p>Wisata dan usaha yang sudah tayang</p>
                </div>
                <a class="es-home-all" href="{{ route('kategori.index') }}">Lihat semua<x-explore.figma-icon name="chevron-green" original /></a>
            </div>
            <x-explore.catalog-grid :cards="$cards" :home-labels="array_column($catalogCategories, 'label', 'key')" />
        </section>

        <section class="es-home-fact" aria-labelledby="fact-title">
            <span class="es-home-fact__icon" aria-hidden="true"><x-explore.figma-icon name="lamp" original /></span>
            <div>
                <h2 id="fact-title">Tahukah Anda?</h2>
                <span class="es-home-fact__label">{{ $dailyFact['category'] }}</span>
                <p>{{ $dailyFact['text'] }}</p>
                <small>Sumber: {{ $dailyFact['source'] }}</small>
            </div>
        </section>

        <section class="es-home-video" aria-labelledby="video-promo-title">
            <div class="es-home-video__heading">
                <h2 id="video-promo-title">Video Promosi</h2>
                <p>Kenali wisata, kuliner, oleh-oleh, dan kerajinan Sumedang.</p>
            </div>
            <div class="es-home-video__player-wrap">
                <video controls muted playsinline preload="metadata" class="es-home-video__player" data-es-promotion-video>
                    <source src="{{ asset('images/home/videopromosi.mp4') }}" type="video/mp4">
                    Browser Anda tidak mendukung pemutaran video. Silakan gunakan browser yang mendukung HTML5 video.
                </video>
                <button type="button" class="es-home-video__sound" data-es-promotion-sound hidden>Aktifkan suara</button>
            </div>
        </section>

        @guest('web')
            <section class="es-home-partner" aria-labelledby="kemitraan-title">
                <div>
                    <span class="es-home-partner__badge">UMKM Naik Kelas</span>
                    <h2 id="kemitraan-title">Ingin Usaha Anda Lebih Terkenal?</h2>
                    <p>Promosikan kuliner, destinasi wisata, atau toko Anda melalui katalog ExploreSumedang.</p>
                </div>
                <a class="es-button es-button--primary" href="{{ route('partner-applications.create') }}">
                    <span>Daftar</span>
                    <span class="sr-only">Menjadi Mitra</span>
                    <x-explore.figma-icon name="chevron-white" original />
                </a>
            </section>
        @endguest

        <section class="es-home-how" aria-labelledby="cara-kerja-title">
            <div class="es-home-how__heading">
                <h2 id="cara-kerja-title">Bagaimana Cara Kerja ExploreSumedang?</h2>
                <p>Temukan destinasi menarik atau promosikan usaha lokal Sumedang dengan langkah yang mudah.</p>
            </div>
            <div class="es-home-how__groups">
                <article class="es-home-how__card es-home-how__card--visitor">
                    <div class="es-home-how__card-heading">
                        <span class="es-home-how__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>
                            </svg>
                        </span>
                        <h3>Untuk Pengunjung</h3>
                    </div>
                    <p class="es-home-how__intro">Jelajahi ExploreSumedang secara bebas tanpa perlu login atau membuat akun. Temukan wisata, kuliner, oleh-oleh, dan kerajinan lokal Sumedang dengan mudah.</p>
                    <p class="es-home-how__notice">Tidak perlu login untuk menjelajah!</p>
                    <ol class="es-home-how__steps">
                        <li><span>1</span>Pilih kategori yang ingin dijelajahi.</li>
                        <li><span>2</span>Temukan destinasi atau produk lokal.</li>
                        <li><span>3</span>Lihat informasi lengkap.</li>
                        <li><span>4</span>Hubungi atau kunjungi tempat yang diinginkan.</li>
                    </ol>
                    <a class="es-button es-button--primary" href="{{ route('kategori.index') }}">Mulai Jelajahi</a>
                </article>

                <article class="es-home-how__card es-home-how__card--partner">
                    <div class="es-home-how__card-heading">
                        <span class="es-home-how__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 21V10l8-6 8 6v11"/><path d="M9 21v-6h6v6"/><path d="M8 9h8"/>
                            </svg>
                        </span>
                        <h3>Untuk Mitra</h3>
                    </div>
                    <p class="es-home-how__intro">Pemilik usaha dapat bergabung sebagai mitra untuk memperkenalkan usaha dan produk lokal melalui ExploreSumedang.</p>
                    <ol class="es-home-how__steps">
                        <li><span>1</span>Daftarkan usaha.</li>
                        <li><span>2</span>Lengkapi informasi profil.</li>
                        <li><span>3</span>Tambahkan produk dan foto.</li>
                        <li><span>4</span>Kelola informasi usaha.</li>
                    </ol>
                    @if($registrationAvailable)
                        <a class="es-button es-button--secondary" href="{{ route('partner-applications.create') }}">Daftar Menjadi Mitra</a>
                    @else
                        <a class="es-button es-button--secondary" href="{{ route('partner-applications.create') }}">Daftar Menjadi Mitra</a>
                    @endif
                </article>
            </div>
        </section>

        <link rel="stylesheet" href="/es-bino-follow-v310-1.css">
        <a class="es-home-bino" href="{{ route('bino-ai.index') }}" aria-label="Buka Bino AI" title="Buka Bino AI">
            <x-explore.bino-mark :size="48" />
        </a>
    </div>
@endsection
