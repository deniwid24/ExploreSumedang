@extends('layouts.public-v2')

@section('title', 'Kategori dan Rekomendasi')
@section('catalog-header', 'directory')

@section('content')
    <div class="es-container es-catalog-page es-public-catalog es-public-catalog--directory">
        <x-explore.search-form compact original-icon catalog-route="kategori.index" prefix="kategori"
            :filters="['q' => $query]" search-label="Cari wisata, kuliner, oleh-oleh, atau kerajinan di rekomendasi"
            search-placeholder="Cari wisata, kuliner, oleh-oleh, atau kerajinan..." search-button="Cari rekomendasi" aria-label="Pencarian rekomendasi" />

        <section aria-labelledby="kategori-title">
            <h1 id="kategori-title">Eksplor Kategori</h1>
            <x-explore.catalog-categories :items="$catalogCategories" compact />
        </section>

        <section class="es-catalog-section" aria-labelledby="rekomendasi-title">
            <div class="es-catalog-heading">
                <div>
                    <h2 id="rekomendasi-title">{{ $query === '' ? 'Rekomendasi Pilihan' : 'Hasil pencarian rekomendasi' }}</h2>
                    @if($query === '')<p>Temukan produk lokal dan destinasi di Sumedang.</p>@endif
                </div>
                @if($query !== '')
                    <a class="es-button es-button--secondary" href="{{ route('kategori.index') }}">Reset pencarian</a>
                @endif
            </div>
            <x-explore.catalog-grid :cards="$cards" :home-labels="array_column($catalogCategories, 'label', 'key')" catalog-variant="directory"
            :empty-title="$query === '' ? 'Belum ada rekomendasi' : 'Data tidak ditemukan'"
                :empty-message="$query === '' ? 'Wisata dan usaha yang sudah dipublikasikan akan muncul di sini.' : 'Coba nama lain atau jelajahi katalog melalui kategori di atas.'" />
        </section>
        <link rel="stylesheet" href="/es-bino-follow-v310-1.css">
        <a class="es-home-bino" href="{{ route('bino-ai.index') }}" aria-label="Buka Bino AI" title="Buka Bino AI">
            <x-explore.bino-mark :size="48" />
        </a>
    </div>
@endsection
