@extends('layouts.public')

@section('title', 'Oleh-Oleh & Buah Tangan Sumedang')

@section('public-header')
    <div class="hidden md:block">
        @parent
    </div>
@endsection

@section('public-footer', '')

@push('page-styles')
    @vite('resources/css/explore-oleh-oleh.css')
@endpush

@section('content')
    @php
        $accountRoute = auth('web')->check() ? 'dashboard' : 'login';
        $categoryQuery = ['category' => $filters['category']];
        $allQuery = $categoryQuery + ($filters['q'] === '' ? [] : ['q' => $filters['q']]) + ($isPreview ? ['preview' => 'figma'] : []);
    @endphp

    {!! file_get_contents(resource_path('images/oleh-oleh-catalog/icons.svg')) !!}

    <div class="oleh-oleh-catalog" @if($isPreview) aria-label="Pratinjau Figma katalog oleh-oleh" @endif>
        <header class="oleh-oleh-mobile-header">
            <a href="#oleh-oleh-query" aria-label="Ke pencarian oleh-oleh"><x-explore.oleh-oleh-icon name="header-search" /></a>
            @if(Route::has($accountRoute))
                <a href="{{ route($accountRoute) }}" class="oleh-oleh-account" aria-label="Akun"><x-explore.oleh-oleh-icon name="account" /></a>
            @else
                <span class="oleh-oleh-account" aria-label="Akun belum tersedia" aria-disabled="true"><x-explore.oleh-oleh-icon name="account" /></span>
            @endif
        </header>

        <div class="oleh-oleh-inset">
            <nav class="oleh-oleh-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('kategori.index') }}"><x-explore.oleh-oleh-icon name="back" />Kategori</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Oleh-Oleh</span>
            </nav>

            <section class="oleh-oleh-hero" aria-labelledby="catalog-title">
                <x-explore.oleh-oleh-icon name="bag" class="oleh-oleh-hero-decoration" />
                <div class="oleh-oleh-hero-content">
                    <span class="oleh-oleh-hero-badge">
                        <x-explore.oleh-oleh-icon name="badge" />
                        {{ $isPreview ? '24+ Toko & Sentra Buah Tangan' : 'Katalog Oleh-Oleh Sumedang' }}
                    </span>
                    <h1 id="catalog-title">Oleh-Oleh &amp; Buah Tangan Sumedang</h1>
                    <p>Bawa pulang kelezatan ubi madu Cilembu, salak bongkok, opak conggeang, dan camilan khas Priangan.</p>
                    <ul class="oleh-oleh-hero-info">
                        <li><x-explore.oleh-oleh-icon :name="$isPreview ? 'verified' : 'bag'" /><span>{{ $isPreview ? 'Contoh Produk UMKM' : 'Direktori UMKM' }}</span></li>
                        <li><x-explore.oleh-oleh-icon :name="$isPreview ? 'delivery' : 'route'" /><span>{{ $isPreview ? 'Bisa Kirim Luar Kota' : 'Kontak dan Rute' }}</span></li>
                    </ul>
                </div>
            </section>

            <form class="oleh-oleh-search" role="search" aria-label="Pencarian oleh-oleh" method="GET" action="{{ route('umkm.index') }}">
                <input type="hidden" name="category" value="{{ $filters['category'] }}">
                <button type="submit" class="oleh-oleh-search-submit" aria-label="Cari oleh-oleh"><x-explore.oleh-oleh-icon name="search" /></button>
                <label class="sr-only" for="oleh-oleh-query">Nama usaha</label>
                <input id="oleh-oleh-query" name="q" type="search" maxlength="100" value="{{ $filters['q'] }}" placeholder="Cari ubi cilembu, opak, oleh-oleh…" @error('q') aria-invalid="true" aria-describedby="oleh-oleh-query-error" @enderror>
                <button type="button" class="oleh-oleh-search-filter" disabled aria-label="Filter lanjutan belum tersedia"><x-explore.oleh-oleh-icon name="filter" /></button>
            </form>
            @error('q')<p class="oleh-oleh-error" id="oleh-oleh-query-error">{{ $message }}</p>@enderror
            @error('category')<p class="oleh-oleh-error">{{ $message }}</p>@enderror
            @error('page')<p class="oleh-oleh-error">{{ $message }}</p>@enderror

            <nav class="oleh-oleh-chips" aria-label="Filter jenis oleh-oleh">
                <a href="{{ route('umkm.index', $allQuery) }}" aria-current="true">Semua</a>
                @foreach(['Ubi Cilembu', 'Tahu Goreng Box', 'Opak & Kerupuk', 'Kopi Lokal'] as $type)
                    <button type="button" @class(['oleh-oleh-chip-unavailable' => ! $isPreview]) disabled aria-label="{{ $type }} — filter belum tersedia">{{ $type }}</button>
                @endforeach
            </nav>

            <section aria-label="Hasil pencarian oleh-oleh">
                @if($isPreview)
                    @include('umkm.oleh-oleh-figma-cards')
                @elseif($businesses->isEmpty())
                    <div class="oleh-oleh-empty">
                        @if($filters['q'] !== '')
                            <h2>Oleh-oleh tidak ditemukan</h2>
                            <a href="{{ route('umkm.index', $categoryQuery) }}">Reset pencarian</a>
                        @else
                            <h2>Belum ada usaha oleh-oleh yang dipublikasikan</h2>
                        @endif
                    </div>
                @else
                    <div class="oleh-oleh-grid">
                        @foreach($businesses as $business)
                            <x-explore.oleh-oleh-card :business="$business" />
                        @endforeach
                    </div>
                    @if($businesses->hasPages())
                        <x-explore.pagination :paginator="$businesses" />
                    @endif
                @endif
            </section>

            <aside class="oleh-oleh-ai" aria-labelledby="oleh-oleh-ai-title">
                <span class="oleh-oleh-ai-icon"><x-explore.oleh-oleh-icon name="help" /></span>
                <div>
                    <h2 id="oleh-oleh-ai-title">Bingung Pilih Oleh-Oleh?</h2>
                    <p>{{ $isPreview ? 'Tanyakan rekomendasi rute dan paket ke Bino AI.' : 'Lihat pratinjau asisten perjalanan Bino AI.' }}</p>
                </div>
                <a href="{{ route('bino-ai.index') }}" aria-label="Buka pratinjau Bino AI"><x-explore.oleh-oleh-icon name="arrow" /></a>
            </aside>
        </div>

        <nav class="oleh-oleh-mobile-nav" aria-label="Navigasi oleh-oleh mobile">
            <a href="{{ route('home') }}"><x-explore.oleh-oleh-icon name="home" />Beranda</a>
            <a href="{{ route('kategori.index') }}"><x-explore.oleh-oleh-icon name="category" />Kategori</a>
            <a href="{{ route('bino-ai.index') }}"><img class="es-bino-mobile-nav-icon" src="{{ asset('images/bino-ai/bino-ai.png') }}" alt="Bino AI">Bino AI</a>
            <a href="{{ route('about.index') }}"><x-explore.oleh-oleh-icon name="about" />Tentang</a>
        </nav>
    </div>
@endsection
