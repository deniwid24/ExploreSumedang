@extends('layouts.public')

@section('title', 'Jasa Lokal & Pemandu Wisata Sumedang')

@section('public-header')
    <div class="hidden md:block">
        @parent
    </div>
@endsection

@section('public-footer', '')

@push('page-styles')
    @vite('resources/css/explore-jasa-lokal.css')
@endpush

@section('content')
    @php
        $accountRoute = auth('web')->check() ? 'dashboard' : 'login';
        $categoryQuery = ['category' => $filters['category']];
        $resetQuery = $categoryQuery + ($isPreview ? ['preview' => 'figma'] : []);
        $serviceTypes = [
            'guide' => 'Pemandu Wisata',
            'car' => 'Sewa Mobil & Motor',
            'camera' => 'Dokumentasi & Foto',
            'utensils' => 'Katering Tradisional',
        ];
    @endphp

    {!! file_get_contents(resource_path('images/jasa-lokal-catalog/icons.svg')) !!}

    <div class="jasa-lokal-catalog" @if($isPreview) aria-label="Pratinjau Figma katalog jasa lokal" @endif>
        <header class="jasa-lokal-header">
            <a href="#jasa-lokal-query" aria-label="Ke pencarian jasa lokal"><x-explore.jasa-lokal-icon name="header-search" /></a>
            @if(Route::has($accountRoute))
                <a href="{{ route($accountRoute) }}" class="jasa-lokal-account" aria-label="Akun"><x-explore.jasa-lokal-icon name="account" /></a>
            @else
                <span class="jasa-lokal-account" aria-disabled="true" aria-label="Akun belum tersedia"><x-explore.jasa-lokal-icon name="account" /></span>
            @endif
        </header>

        <section class="jasa-lokal-hero jasa-lokal-inset" aria-labelledby="jasa-lokal-title">
            <div class="jasa-lokal-hero-meta">
                <p class="jasa-lokal-kicker"><x-explore.jasa-lokal-icon name="store" /><span>Katalog Layanan Priangan</span></p>
                <p class="jasa-lokal-hero-badge">
                    <x-explore.jasa-lokal-icon :name="$isPreview ? 'verification' : 'all'" />
                    <span>{{ $isPreview ? 'Contoh Penyedia Jasa' : 'Direktori Penyedia Jasa' }}</span>
                </p>
            </div>
            <h1 id="jasa-lokal-title">Jasa Lokal &amp; Pemandu Wisata Sumedang</h1>
            <p class="jasa-lokal-intro">Layanan ramah masyarakat lokal: tour guide ramah, sewa transportasi, fotografer lanskap, hingga katering prasmanan Sunda.</p>

            <form action="{{ route('umkm.index') }}" method="GET" role="search" aria-label="Pencarian jasa lokal" class="jasa-lokal-search">
                <input type="hidden" name="category" value="{{ $filters['category'] }}">
                <button type="submit" aria-label="Cari penyedia jasa"><x-explore.jasa-lokal-icon name="search" /></button>
                <label for="jasa-lokal-query" class="sr-only">Nama penyedia jasa</label>
                <input id="jasa-lokal-query" type="search" name="q" maxlength="100" value="{{ $filters['q'] }}"
                    placeholder="{{ $isPreview ? 'Cari pemandu, sewa kendaraan, jasa...' : 'Cari nama penyedia jasa...' }}"
                    @error('q') aria-invalid="true" aria-describedby="jasa-lokal-query-error" @enderror>
            </form>
            @error('q')<p id="jasa-lokal-query-error" class="jasa-lokal-error">{{ $message }}</p>@enderror

            <nav class="jasa-lokal-chips" aria-label="Filter jenis jasa" tabindex="0">
                <a href="{{ route('umkm.index', $resetQuery) }}" aria-current="true"><x-explore.jasa-lokal-icon name="all" />Semua</a>
                @foreach($serviceTypes as $icon => $label)
                    <button type="button" disabled aria-label="{{ $label }} — filter belum tersedia" @class(['jasa-lokal-chip-unavailable' => ! $isPreview])>
                        <x-explore.jasa-lokal-icon :name="$icon" />{{ $label }}
                    </button>
                @endforeach
            </nav>
        </section>

        <div class="jasa-lokal-inset">
            <section aria-labelledby="jasa-lokal-results-title">
                <div class="jasa-lokal-results-heading">
                    <h2 id="jasa-lokal-results-title">{{ $isPreview ? 'Daftar Rekomendasi Jasa' : 'Daftar Penyedia Jasa' }}</h2>
                    <p>{{ $isPreview ? 'Menampilkan 6 jasa' : 'Menampilkan '.$businesses->total().' penyedia' }}</p>
                </div>

                @if($isPreview)
                    @include('umkm.jasa-lokal-figma-cards')
                @elseif($businesses->isEmpty())
                    <div class="jasa-lokal-empty">
                        @if($filters['q'] !== '')
                            <h3>Penyedia jasa tidak ditemukan</h3>
                            <a href="{{ route('umkm.index', $categoryQuery) }}">Reset pencarian</a>
                        @else
                            <h3>Belum ada penyedia jasa yang dipublikasikan</h3>
                        @endif
                    </div>
                @else
                    <div class="jasa-lokal-grid">
                        @foreach($businesses as $business)
                            <x-explore.jasa-lokal-card :business="$business" />
                        @endforeach
                    </div>
                    @if($businesses->hasPages())
                        <x-explore.pagination :paginator="$businesses" item-label="penyedia jasa" navigation-label="Halaman katalog jasa lokal" />
                    @endif
                @endif
            </section>

            <aside class="jasa-lokal-registration" aria-labelledby="jasa-lokal-registration-title">
                <span class="jasa-lokal-registration-icon"><x-explore.jasa-lokal-icon name="handshake" /></span>
                <div class="jasa-lokal-registration-copy">
                    <h2 id="jasa-lokal-registration-title">Punya Jasa Wisata di Sumedang?</h2>
                    <p>{{ $isPreview ? 'Daftarkan gratis untuk mendukung UMKM daerah' : 'Pendaftaran penyedia jasa belum tersedia.' }}</p>
                </div>
                <button type="button" disabled aria-label="Daftar penyedia jasa belum tersedia">Daftar <x-explore.jasa-lokal-icon name="arrow" /></button>
            </aside>
        </div>

        <nav class="jasa-lokal-mobile-nav" aria-label="Navigasi jasa lokal mobile">
            <a href="{{ route('home') }}"><x-explore.jasa-lokal-icon name="home" />Beranda</a>
            <a href="{{ route('kategori.index') }}"><x-explore.jasa-lokal-icon name="category" />Kategori</a>
            <a href="{{ route('bino-ai.index') }}"><img class="es-bino-mobile-nav-icon" src="{{ asset('images/bino-ai/bino-ai.png') }}" alt="Bino AI">Bino AI</a>
            <a href="{{ route('about.index') }}"><x-explore.jasa-lokal-icon name="about" />Tentang</a>
        </nav>
    </div>
@endsection
