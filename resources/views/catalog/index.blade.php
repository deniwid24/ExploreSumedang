@extends('layouts.public-v2')

@php
    $catalogTitles = [
        'wisata' => ['Destinasi Wisata Unggulan', 'Jelajahi keindahan alam Priangan, curug asri, dan rekreasi keluarga Sumedang', 'wisata', 'wisata'],
        'kuliner' => ['Kuliner Khas Unggulan', 'Nikmati kelezatan kuliner otentik khas Tatar Sumedang dan rumah makan pilihan', 'usaha kuliner', 'kuliner'],
        'kerajinan' => ['Kerajinan & Kriya Unggulan', 'Sentuhan seni dan kreativitas karya pengrajin lokal Sumedang, dari anyaman bambu bernilai seni hingga keramik tanah liat Priangan', 'usaha kriya', 'Kerajinan'],
        'oleh-oleh' => ['Oleh-Oleh Khas Unggulan', 'Bawa pulang kelezatan ubi madu Cilembu, keripik gurih, dan aneka buah tangan khas Priangan Sumedang', 'usaha oleh-oleh', 'oleh-oleh'],
    ];
    [$heading, $description, $itemLabel, $emptyLabel] = $catalogTitles[$catalogKey];
    $pageTitle = $heading;
    $isTourism = $catalogKey === 'wisata';
    $catalogRoute = $isTourism ? 'wisata.index' : 'umkm.index';
    $category = $isTourism ? [] : ['category' => $catalogKey];
    $searching = $filters['q'] !== '' || ($isTourism && $filters['category'] !== '');
@endphp

@section('catalog-header', $catalogKey)
@section('back-url', route('kategori.index'))
@section('back-label', 'Kembali ke kategori')

@section('content')
    <div class="es-container es-catalog-page es-public-catalog es-public-catalog--listing es-public-catalog--{{ $catalogKey }}">
        <x-explore.search-form compact :catalog-route="$catalogRoute" prefix="katalog" :filters="$filters"
            :catalog-search-icon="$catalogKey === 'kerajinan' ? 'search-kerajinan' : 'search'"
            :categories="$isTourism ? $categories : []" :filter-disclosure="$isTourism" :fixed-category="$category['category'] ?? null"
            :search-label="'Cari nama '.$itemLabel" :search-placeholder="'Cari nama '.$itemLabel"
            :search-button="'Cari '.$itemLabel" :aria-label="'Pencarian '.$itemLabel" />

        <div>
            <p class="es-public-catalog__switch-title">Eksplor Kategori</p>
            <x-explore.catalog-categories :items="$catalogCategories" :current="$catalogKey" compact />
        </div>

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
                <x-explore.catalog-grid :cards="$cards" :show-contact="!$isTourism" :catalog-variant="$catalogKey" show-meta
                    :empty-title="$searching ? ucfirst($itemLabel).' tidak ditemukan' : 'Belum ada '.($isTourism ? 'wisata' : 'usaha '.$emptyLabel).' yang dipublikasikan'"
                    :empty-message="$searching ? 'Coba nama lain atau reset pencarian.' : 'Kunjungi kembali halaman ini untuk melihat pilihan yang tersedia.'" />
                <x-explore.pagination :paginator="$paginator" :item-label="$itemLabel" :navigation-label="'Halaman katalog '.$itemLabel" compact-single-page />
            @endif
        </section>
        <a class="es-catalog-bino" href="{{ route('bino-ai.index') }}" aria-label="Buka Bino AI" title="Buka Bino AI">
            <x-explore.bino-mark :size="38" />
        </a>
    </div>
@endsection
