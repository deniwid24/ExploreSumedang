@extends('layouts.public-v2')

@php
    $catalogTitles = [
        'wisata' => ['Destinasi Wisata Unggulan', 'Jelajahi keindahan alam Priangan, curug asri, dan rekreasi keluarga Sumedang', 'wisata', 'wisata'],
        'penginapan' => ['Penginapan, Glamping & Villa Sumedang', 'Temukan peristirahatan nyaman di kaki bukit, tepi sungai alami, dan pusat kota Sumedang.', 'penginapan', 'penginapan'],
        'umkm' => ['Jelajahi UMKM Sumedang', 'Temukan usaha lokal berdasarkan nama atau kategori.', 'UMKM', 'UMKM'],
        'jasa-lokal' => ['Jasa Lokal & Pemandu Wisata Sumedang', 'Temukan penyedia jasa di Sumedang berdasarkan nama.', 'penyedia jasa', 'penyedia jasa'],
        'kuliner' => ['Kuliner Khas Unggulan', 'Nikmati kelezatan kuliner otentik khas Tatar Sumedang dan rumah makan pilihan', 'usaha kuliner', 'usaha kuliner'],
        'kerajinan' => ['Kerajinan & Kriya Unggulan', 'Sentuhan seni dan kreativitas karya pengrajin lokal Sumedang, dari anyaman bambu bernilai seni hingga keramik tanah liat Priangan', 'usaha kriya', 'usaha Kerajinan'],
        'oleh-oleh' => ['Oleh-Oleh Khas Unggulan', 'Bawa pulang kelezatan ubi madu Cilembu, keripik gurih, dan aneka buah tangan khas Priangan Sumedang', 'usaha oleh-oleh', 'usaha oleh-oleh'],
    ];
    [$heading, $description, $itemLabel, $emptySubject] = $catalogTitles[$catalogKey];
    $heading = $catalogHeading ?? $heading;
    $pageTitle = $heading;
    $isLodging = $catalogKey === 'penginapan';
    $isLocalService = $catalogKey === 'jasa-lokal';
    $isTourism = $catalogKey === 'wisata' || $isLodging;
    $catalogRoute = $isTourism ? 'wisata.index' : 'umkm.index';
    $canFilter = in_array($catalogKey, ['wisata', 'umkm'], true);
    $hasCategoryFilters = in_array($catalogKey, ['kuliner', 'oleh-oleh', 'kerajinan'], true);
    $searchPlaceholders = [
        'wisata' => 'Cari destinasi wisata di Sumedang...',
        'kuliner' => 'Cari makanan atau tempat kuliner...',
        'oleh-oleh' => 'Cari produk oleh-oleh Sumedang...',
        'kerajinan' => 'Cari produk kerajinan Sumedang...',
    ];
    $searchPlaceholder = $searchPlaceholders[$catalogKey] ?? 'Cari nama '.$itemLabel;
    $category = $canFilter ? [] : ['category' => $catalogKey];
    $hasAdditionalFilters = count(array_filter($filters, fn ($value, $key) => !in_array($key, ['q', 'category'], true)
        && $value !== '', ARRAY_FILTER_USE_BOTH)) > 0;
    $searching = $filters['q'] !== '' || ($canFilter && $filters['category'] !== '') || $hasAdditionalFilters;
    $catalogVariant = $isLodging ? 'wisata' : $catalogKey;
@endphp

@section('catalog-header', $catalogVariant)
@section('back-url', route('kategori.index'))
@section('back-label', 'Kembali ke kategori')

@section('content')
    <div class="es-container es-catalog-page es-public-catalog es-public-catalog--listing es-public-catalog--{{ $catalogVariant }}">
        <x-explore.search-form compact :catalog-route="$catalogRoute" prefix="katalog" :filters="$filters"
            :catalog-search-icon="$catalogKey === 'kerajinan' ? 'search-kerajinan' : 'search'"
            :filter-options="$filterOptions ?? []"
            :categories="$canFilter ? $categories : []" :filter-disclosure="$canFilter || $hasCategoryFilters" :fixed-category="$category['category'] ?? null"
            :category-label="$isTourism ? 'Jenis wisata' : 'Kategori usaha'"
            :product-kind-label="$catalogKey === 'kuliner' ? 'Jenis kuliner' : 'Jenis produk'"
            :product-label="$catalogKey === 'kerajinan' ? 'Produk kerajinan' : 'Produk'"
            :search-label="'Cari nama '.$itemLabel" :search-placeholder="$searchPlaceholder"
            :search-button="'Cari '.$itemLabel" :aria-label="'Pencarian '.$itemLabel" />

        <div>
            <p class="es-public-catalog__switch-title">Eksplor Kategori</p>
            <x-explore.catalog-categories :items="$catalogCategories" :current="$catalogVariant" compact />
        </div>

        <section class="es-catalog-section" aria-labelledby="judul-katalog">
            <header class="es-catalog-intro">
                <h1 id="judul-katalog">{{ $heading }}</h1>
                <p>{{ $description }}</p>
            </header>
            @if($searching)
                <div class="es-catalog-heading">
                    <h2>{{ $filters['q'] !== '' ? 'Hasil pencarian' : 'Hasil filter' }}</h2>
                    <a class="es-button es-button--secondary" href="{{ route($catalogRoute, $category) }}">Reset pencarian</a>
                </div>
            @endif
            @if(!($craftCategoryAvailable ?? true))
                <x-explore.empty-state empty-title="Kategori Kerajinan belum tersedia" empty-message="Jelajahi kategori lain sambil menunggu katalog Kerajinan tersedia." />
            @else
                <x-explore.catalog-grid :cards="$cards" :show-contact="!$isTourism" :show-summary="$showDestinationSummary ?? false"
                    :catalog-variant="$catalogVariant" show-meta
                    :price-note="$isLodging || $isLocalService ? 'Tarif belum tersedia' : null"
                    :empty-title="$searching
                        ? ($isLocalService ? 'Penyedia jasa tidak ditemukan' : ($isLodging ? 'Penginapan tidak ditemukan' : 'Data tidak ditemukan'))
                        : 'Belum ada '.$emptySubject.' yang dipublikasikan'"
                    :empty-message="$searching ? 'Coba ubah kata pencarian atau filter.' : 'Kunjungi kembali halaman ini untuk melihat pilihan yang tersedia.'" />
                <x-explore.pagination :paginator="$paginator" :item-label="$itemLabel"
                    :navigation-label="'Halaman katalog '.($isLocalService ? 'jasa lokal' : $itemLabel)" compact-single-page />
            @endif
        </section>
        <link rel="stylesheet" href="/es-bino-follow-v310-1.css">
        <a class="es-catalog-bino" href="{{ route('bino-ai.index') }}" aria-label="Buka Bino AI" title="Buka Bino AI">
            <x-explore.bino-mark :size="38" />
        </a>
    </div>
@endsection
