@extends('layouts.public-v2')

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
                <span class="es-home-hero__avatar" aria-hidden="true"></span>
                Tanya Bino AI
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
                <p>Waduk Jatigede di Sumedang menampung air dari Sungai Cimanuk. Airnya dimanfaatkan untuk irigasi dan penyediaan air baku.</p>
            </div>
        </section>

        @guest('web')
            <section class="es-home-partner" aria-labelledby="kemitraan-title">
                <div>
                    <span class="es-home-partner__badge">UMKM Naik Kelas</span>
                    <h2 id="kemitraan-title">Ingin Usaha Anda Lebih Terkenal?</h2>
                    <p>Promosikan kuliner, destinasi wisata, atau toko Anda melalui katalog ExploreSumedang.</p>
                </div>
                <x-explore.partner-registration-link :available="$registrationAvailable" status-id="home-partner-status"
                    class="es-button es-button--primary" show-chevron />
            </section>
        @endguest

        <a class="es-home-bino" href="{{ route('bino-ai.index') }}" aria-label="Buka Bino AI" title="Buka Bino AI">
            <span aria-hidden="true"></span>
        </a>
    </div>
@endsection
