@extends('layouts.public')

@section('title', 'Kerajinan & Kriya Khas Sumedang')
@section('public-header', '')
@section('public-footer', '')

@push('page-styles')
    @vite(['resources/css/explore-home.css', 'resources/css/explore-kerajinan.css'])
@endpush

@section('content')
    @php
        $accountRoute = auth('web')->check() ? 'dashboard' : 'login';
        $craftUrl = route('umkm.index', ['category' => 'kerajinan'] + ($isPreview ? ['preview' => 'figma'] : []));
    @endphp

    <div class="home-frame craft-frame">
        <header class="home-header">
            <x-explore.home-navigation class="home-header-nav" active="kerajinan" />
            <x-explore.desktop-navigation class="col-start-2 justify-self-center" />
            <a class="home-account" @if(Route::has($accountRoute)) href="{{ route($accountRoute) }}" @else aria-disabled="true" @endif aria-label="Akun">
                <i class="home-icon home-icon-account" aria-hidden="true"></i>
            </a>
        </header>

        <section class="craft-hero" aria-labelledby="craft-title">
            <div class="craft-hero-toolbar">
                @if($isPreview || $craftCategoryAvailable)
                    <p class="craft-hero-badge"><i class="craft-icon craft-icon-flame" aria-hidden="true"></i>{{ $isPreview ? '18+ Pengrajin & Sentra Kriya' : number_format($businesses->total(), 0, ',', '.').' Usaha Kriya' }}</p>
                @endif
                <button class="craft-share" type="button" disabled aria-label="Berbagi belum tersedia"><i class="craft-icon craft-icon-share" aria-hidden="true"></i></button>
            </div>
            <h1 id="craft-title">Kerajinan &amp; Kriya Khas<br class="craft-mobile-break"> Sumedang</h1>
            <p class="craft-hero-description">Karya seni tradisional, anyaman bambu, ukiran kayu, dan sentra kerajinan kearifan lokal bernilai estetika tinggi.</p>
            @if($isPreview)
                <dl class="craft-summary" aria-label="Ringkasan contoh desain">
                    <div><dt>Kearifan Lokal</dt><dd>100%</dd></div>
                    <div><dt>Ulasan Rata-rata</dt><dd>4.8+</dd></div>
                    <div><dt>Lingkungan</dt><dd>Ramah</dd></div>
                </dl>
            @else
                <dl class="craft-summary" aria-label="Ringkasan kerajinan">
                    <div><dt>Usaha ditemukan</dt><dd>{{ number_format($businesses->total(), 0, ',', '.') }}</dd></div>
                    <div aria-hidden="true"></div>
                    <div aria-hidden="true"></div>
                </dl>
            @endif
        </section>

        <div class="home-inset craft-content">
            <form class="craft-search" method="GET" action="{{ route('umkm.index') }}" role="search" aria-label="Pencarian usaha kriya">
                <input type="hidden" name="category" value="kerajinan">
                <button type="submit" aria-label="Cari usaha kriya"><i class="craft-icon craft-icon-search" aria-hidden="true"></i></button>
                <input type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" aria-label="Cari nama usaha kriya" placeholder="{{ $isPreview ? 'Cari produk kriya, anyaman, pengrajin...' : 'Cari nama usaha kriya...' }}" @error('q') aria-invalid="true" aria-describedby="craft-search-error" @enderror>
                @error('q')<p class="sr-only" role="alert" id="craft-search-error">{{ $message }}</p>@enderror
            </form>

            <div class="craft-filters" role="group" aria-label="Filter jenis kriya">
                <a href="{{ $craftUrl }}" class="craft-filter-selected" @if($filters['q'] === '') aria-current="page" @endif>Semua</a>
                <button type="button" disabled>Anyaman Bambu</button>
                <button type="button" disabled>Batik Sumedang</button>
                <button type="button" disabled>Kriya Kayu</button>
                <button type="button" disabled>Aksesoris Sunda</button>
            </div>

            <section class="craft-grid" aria-label="{{ $isPreview ? 'Pratinjau data contoh Figma' : 'Daftar usaha kriya' }}">
                @if($isPreview)
                    @include('umkm.kerajinan-preview')
                @else
                    @forelse($businesses as $business)
                        @php($cover = $business->images->first(fn ($image) => $image->public_url !== null))
                        <x-explore.kerajinan-card :card="[
                            'name' => $business->name,
                            'location' => $business->district,
                            'description' => $business->summary ?: $business->description,
                            'badge' => $business->category->name,
                            'image' => $cover?->public_url,
                            'imageAlt' => $cover?->alt_text ?: $business->name,
                            'action' => 'Detail Sentra',
                            'href' => route('umkm.show', $business->slug),
                        ]" />
                    @empty
                        <div class="craft-empty" role="status">
                            @if(!$craftCategoryAvailable)
                                <p>Kategori Kerajinan belum tersedia.</p>
                            @elseif($filters['q'] !== '')
                                <p>Usaha kriya tidak ditemukan untuk pencarian ini.</p>
                            @else
                                <p>Belum ada usaha Kerajinan yang dipublikasikan.</p>
                            @endif
                        </div>
                    @endforelse
                @endif
            </section>

            @unless($isPreview)
                <x-explore.pagination :paginator="$businesses" />
            @endunless

            <section class="craft-collaboration" aria-labelledby="craft-collaboration-title">
                <span class="craft-collaboration-badge">Kolaborasi Pengrajin</span>
                <h2 id="craft-collaboration-title">Punya Sentra Kriya di Sumedang?</h2>
                <p>Daftarkan karya Anda di direktori Explore Sumedang dan jangkau wisatawan nusantara secara langsung.</p>
                <div class="craft-collaboration-actions">
                    <button class="craft-partner" type="button" disabled aria-label="Daftar Mitra Gratis belum tersedia">Daftar Mitra Gratis</button>
                    <button class="craft-guide" type="button" disabled aria-label="Panduan Kurasi belum tersedia">Panduan Kurasi<i class="craft-icon craft-icon-external" aria-hidden="true"></i></button>
                </div>
            </section>
        </div>

        <x-explore.home-navigation class="home-bottom-nav" active="kerajinan" />
    </div>
@endsection
