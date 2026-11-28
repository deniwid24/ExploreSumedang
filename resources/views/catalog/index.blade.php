@extends('layouts.public-v2')

@php
    $catalogTitles = [
        'wisata' => ['Wisata Sumedang', 'Jelajahi destinasi wisata yang dapat Anda kunjungi.', 'wisata', 'wisata'],
        'kuliner' => ['Kuliner Sumedang', 'Temukan tempat makan dan usaha kuliner lokal.', 'usaha kuliner', 'kuliner'],
        'kerajinan' => ['Kerajinan Sumedang', 'Kenali usaha dan sentra kerajinan lokal.', 'usaha kriya', 'Kerajinan'],
        'oleh-oleh' => ['Oleh-Oleh Sumedang', 'Temukan toko oleh-oleh dan buah tangan lokal.', 'usaha oleh-oleh', 'oleh-oleh'],
    ];
    [$heading, $description, $itemLabel, $emptyLabel] = $catalogTitles[$catalogKey];
    $isTourism = $catalogKey === 'wisata';
    $catalogRoute = $isTourism ? 'wisata.index' : 'umkm.index';
    $category = $isTourism ? [] : ['category' => $catalogKey];
    $searching = $filters['q'] !== '' || ($isTourism && $filters['category'] !== '');
@endphp

@section('title', $heading)
@section('back-url', route('kategori.index'))
@section('back-label', 'Kembali ke kategori')

@section('content')
    <div class="es-container es-catalog-page">
        <x-explore.search-form compact :catalog-route="$catalogRoute" prefix="katalog" :filters="$filters"
            :categories="$isTourism ? $categories : []" :fixed-category="$category['category'] ?? null"
            :search-label="'Cari nama '.$itemLabel" :search-placeholder="'Cari nama '.$itemLabel"
            :search-button="'Cari '.$itemLabel" :aria-label="'Pencarian '.$itemLabel" />

        <x-explore.catalog-categories :items="$catalogCategories" :current="$catalogKey" />

        <section class="es-catalog-section" aria-labelledby="judul-katalog">
            <header class="es-catalog-intro">
                <h1 id="judul-katalog">{{ $heading }}</h1>
                <p>{{ $description }}</p>
            </header>
            @if($searching)
                <div class="es-catalog-heading">
                    <h2>Hasil pencarian</h2>
                    <a class="es-button es-button--secondary" href="{{ route($catalogRoute, $category) }}">Reset pencarian</a>
                </div>
            @endif
            @if(!($craftCategoryAvailable ?? true))
                <x-explore.empty-state empty-title="Kategori Kerajinan belum tersedia" empty-message="Jelajahi kategori lain sambil menunggu katalog Kerajinan tersedia." />
            @else
                <x-explore.catalog-grid :cards="$cards" :show-contact="!$isTourism"
                    :empty-title="$searching ? ucfirst($itemLabel).' tidak ditemukan' : 'Belum ada '.($isTourism ? 'wisata' : 'usaha '.$emptyLabel).' yang dipublikasikan'"
                    :empty-message="$searching ? 'Coba nama lain atau reset pencarian.' : 'Kunjungi kembali halaman ini untuk melihat pilihan yang tersedia.'" />
                <x-explore.pagination :paginator="$paginator" :item-label="$itemLabel" :navigation-label="'Halaman katalog '.$itemLabel" />
            @endif
        </section>
    </div>
@endsection
