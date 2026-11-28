@extends('layouts.public-v2')

@section('title', 'Kategori dan Rekomendasi')

@section('content')
    <div class="es-container es-catalog-page">
        <x-explore.search-form compact catalog-route="kategori.index" prefix="kategori"
            :filters="['q' => $query]" search-label="Cari nama wisata atau usaha di rekomendasi"
            search-placeholder="Cari di rekomendasi" search-button="Cari rekomendasi" aria-label="Pencarian rekomendasi" />

        <section aria-labelledby="kategori-title">
            <h1 id="kategori-title">Eksplor Kategori</h1>
            <x-explore.catalog-categories :items="$catalogCategories" />
        </section>

        <section class="es-catalog-section" aria-labelledby="rekomendasi-title">
            <div class="es-catalog-heading">
                <h2 id="rekomendasi-title">{{ $query === '' ? 'Rekomendasi Pilihan' : 'Hasil pencarian rekomendasi' }}</h2>
                @if($query !== '')
                    <a class="es-button es-button--secondary" href="{{ route('kategori.index') }}">Reset pencarian</a>
                @endif
            </div>
            <x-explore.catalog-grid :cards="$cards"
                :empty-title="$query === '' ? 'Belum ada rekomendasi' : 'Tidak ada rekomendasi yang cocok'"
                :empty-message="$query === '' ? 'Wisata dan usaha yang sudah dipublikasikan akan muncul di sini.' : 'Coba nama lain atau jelajahi katalog melalui kategori di atas.'" />
        </section>
    </div>
@endsection
