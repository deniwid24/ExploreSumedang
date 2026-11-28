@extends('layouts.public-v2')

@section('title', 'Beranda')

@section('content')
    <div class="es-container es-catalog-page">
        <x-explore.search-form compact catalog-route="kategori.index" prefix="beranda"
            search-label="Cari nama wisata atau usaha di rekomendasi" search-placeholder="Cari di rekomendasi"
            search-button="Cari rekomendasi" aria-label="Pencarian rekomendasi" />

        <x-explore.catalog-categories :items="$catalogCategories" />

        <section class="es-home-hero" aria-labelledby="beranda-title">
            <h1 id="beranda-title">Jelajahi Pesona Sumedang</h1>
            <p>Temukan tempat wisata, kuliner, oleh-oleh, dan kerajinan lokal.</p>
            <a class="es-button es-button--secondary" href="{{ route('bino-ai.index') }}">Tanya Bino AI <span aria-hidden="true">→</span></a>
        </section>

        <section class="es-catalog-section" aria-labelledby="pilihan-title">
            <div class="es-catalog-heading">
                <h2 id="pilihan-title">Rekomendasi Pilihan</h2>
                <a class="es-button es-button--secondary" href="{{ route('kategori.index') }}">Lihat kategori</a>
            </div>
            <x-explore.catalog-grid :cards="$cards" />
        </section>

        @guest('web')
            <section class="es-home-partner" aria-labelledby="kemitraan-title">
                <div>
                    <h2 id="kemitraan-title">Promosikan usaha Anda</h2>
                    @if($registrationAvailable)
                        <p>Ajukan kemitraan untuk menampilkan usaha lokal Anda di ExploreSumedang.</p>
                    @else
                        <p>Pendaftaran mitra belum dibuka.</p>
                    @endif
                </div>
                @if($registrationAvailable)
                    <a class="es-button es-button--primary" href="{{ route('partner-applications.create') }}">Daftar Mitra</a>
                @endif
            </section>
        @endguest
    </div>
@endsection
