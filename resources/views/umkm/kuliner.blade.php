@extends('layouts.public')

@section('title', 'Kuliner Tradisional & Khas Sumedang')

@section('public-header')
    <div class="hidden md:block">
        @parent
    </div>
@endsection

@section('public-footer', '')

@push('page-styles')
    @vite('resources/css/explore-kuliner.css')
@endpush

@section('content')
    @php
        $accountRoute = auth('web')->check() ? 'dashboard' : 'login';
        $categoryQuery = ['category' => $filters['category']];
        $resetQuery = $categoryQuery + ($isPreview ? ['preview' => 'figma'] : []);
        $cuisineTypes = ['Tahu Sumedang', 'Ikan Bakar & Seafood', 'Nasi Liwet & Sunda', 'Sate & Olahan Daging', 'Kopi & Kedai Santai'];
    @endphp

    {!! file_get_contents(resource_path('images/kuliner-catalog/icons.svg')) !!}

    <div class="kuliner-catalog" @if($isPreview) aria-label="Pratinjau Figma katalog kuliner" @endif>
        <header class="kuliner-header">
            <a href="#kuliner-query" aria-label="Ke pencarian kuliner"><x-explore.kuliner-icon name="header-search" /></a>
            @if(Route::has($accountRoute))
                <a href="{{ route($accountRoute) }}" class="kuliner-account" aria-label="Akun"><x-explore.kuliner-icon name="account" /></a>
            @else
                <span class="kuliner-account" aria-disabled="true" aria-label="Akun belum tersedia"><x-explore.kuliner-icon name="account" /></span>
            @endif
        </header>

        <div class="kuliner-inset">
            <div class="kuliner-crumb-row">
                <nav class="kuliner-breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ route('kategori.index') }}"><x-explore.kuliner-icon name="back" />Kategori</a>
                    <span aria-hidden="true">/</span><span aria-current="page">Kuliner</span>
                </nav>
                @if($isPreview)
                    <span class="kuliner-official"><x-explore.kuliner-icon name="verified" />Pratinjau Sentra</span>
                @endif
            </div>

            <section class="kuliner-intro" aria-labelledby="catalog-title">
                <div class="kuliner-badges">
                    <span><x-explore.kuliner-icon name="cutlery" />{{ $isPreview ? 'Contoh Sentra Kuliner' : 'Direktori Kuliner Sumedang' }}</span>
                    <span><x-explore.kuliner-icon name="leaf" />Cita Rasa Pasundan</span>
                </div>
                <h1 id="catalog-title">Kuliner Tradisional &amp; Khas Sumedang</h1>
                <p>Jelajahi kelezatan legendaris mulai dari Tahu Sumedang otentik, olahan ikan air tawar, nasi liwet kastrol, hingga kopi lereng Tampomas.</p>
            </section>

            <form class="kuliner-search" action="{{ route('umkm.index') }}" method="GET" role="search" aria-label="Pencarian kuliner">
                <input type="hidden" name="category" value="{{ $filters['category'] }}">
                <div class="kuliner-search-field">
                    <button type="submit" aria-label="Cari usaha kuliner"><x-explore.kuliner-icon name="search" /></button>
                    <label for="kuliner-query" class="sr-only">Nama usaha kuliner</label>
                    <input id="kuliner-query" type="search" name="q" maxlength="100" value="{{ $filters['q'] }}"
                        placeholder="{{ $isPreview ? 'Cari tahu sumedang, rumah makan, olahan ikan...' : 'Cari nama usaha kuliner...' }}"
                        @error('q') aria-invalid="true" aria-describedby="kuliner-query-error" @enderror>
                </div>
                <button class="kuliner-filter" type="button" disabled aria-label="Filter lanjutan belum tersedia"><x-explore.kuliner-icon name="filter" /></button>
            </form>
            @error('q')<p id="kuliner-query-error" class="kuliner-error">{{ $message }}</p>@enderror

            <nav class="kuliner-chips" aria-label="Filter jenis kuliner" tabindex="0">
                <a href="{{ route('umkm.index', $resetQuery) }}" aria-current="true">Semua</a>
                @foreach($cuisineTypes as $label)
                    <button type="button" disabled aria-label="{{ $label }} — filter belum tersedia" @class(['kuliner-chip-unavailable' => ! $isPreview])>{{ $label }}</button>
                @endforeach
            </nav>

            <section aria-label="Hasil katalog kuliner">
                <div class="kuliner-results">
                    <p>{{ $isPreview ? 'Menampilkan 6 sentra kuliner unggulan' : 'Menampilkan '.$businesses->total().' usaha kuliner' }}</p>
                    @if($isPreview)
                        <button type="button" disabled aria-label="Urutkan: Terpopuler — pengurutan belum tersedia">Urutkan: Terpopuler <x-explore.kuliner-icon name="chevron" /></button>
                    @else
                        <p class="kuliner-order">Urutan: Terbaru</p>
                    @endif
                </div>

                @if($isPreview)
                    @include('umkm.kuliner-figma-cards')
                @elseif($businesses->isEmpty())
                    <div class="kuliner-empty">
                        @if($filters['q'] !== '')
                            <h2>Usaha kuliner tidak ditemukan</h2>
                            <a href="{{ route('umkm.index', $categoryQuery) }}">Reset pencarian</a>
                        @else
                            <h2>Belum ada usaha kuliner yang dipublikasikan</h2>
                        @endif
                    </div>
                @else
                    <div class="kuliner-grid">
                        @foreach($businesses as $business)
                            <x-explore.kuliner-card :business="$business" />
                        @endforeach
                    </div>
                    @if($businesses->hasPages())
                        <x-explore.pagination :paginator="$businesses" item-label="usaha kuliner" navigation-label="Halaman katalog kuliner" />
                    @endif
                @endif
            </section>

            <aside class="kuliner-registration" aria-labelledby="kuliner-registration-title">
                <div class="kuliner-registration-info">
                    <span class="kuliner-registration-icon"><x-explore.kuliner-icon name="crossed-cutlery" /></span>
                    <div>
                        <h2 id="kuliner-registration-title">Punya Usaha Kuliner di Sumedang?</h2>
                        <p>{{ $isPreview ? 'Pratinjau informasi pendaftaran usaha kuliner di ExploreSumedang.' : 'Pendaftaran usaha kuliner belum tersedia.' }}</p>
                    </div>
                </div>
                <button type="button" disabled aria-label="Daftar Kuliner belum tersedia">Daftar Kuliner <x-explore.kuliner-icon name="register-arrow" /></button>
            </aside>
        </div>

        <nav class="kuliner-mobile-nav" aria-label="Navigasi kuliner mobile">
            <a href="{{ route('home') }}"><x-explore.kuliner-icon name="home" />Beranda</a>
            <a href="{{ route('kategori.index') }}"><x-explore.kuliner-icon name="category" />Kategori</a>
            <a href="{{ route('bino-ai.index') }}"><img class="es-bino-mobile-nav-icon" src="{{ asset('images/bino-ai/bino-ai.png') }}" alt="Bino AI">Bino AI</a>
            <a href="{{ route('about.index') }}"><x-explore.kuliner-icon name="about" />Tentang</a>
        </nav>
    </div>
@endsection
