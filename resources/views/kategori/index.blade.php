@extends('layouts.public')

@section('title', 'Kategori Potensi Lokal')
@section('public-header', '')
@section('public-footer', '')

@push('page-styles')
    @vite(['resources/css/explore-home.css', 'resources/css/explore-kategori.css'])
@endpush

@section('content')
    @php($accountRoute = auth('web')->check() ? 'dashboard' : 'login')

    <div class="home-frame kategori-frame">
        <header class="home-header">
            <x-explore.home-navigation class="home-header-nav" active="kategori" />
            <x-explore.desktop-navigation class="col-start-2 justify-self-center" />
            <a class="home-account" @if(Route::has($accountRoute)) href="{{ route($accountRoute) }}" @else aria-disabled="true" @endif aria-label="Akun">
                <i class="home-icon home-icon-account" aria-hidden="true"></i>
            </a>
        </header>

        <div class="home-inset kategori-content">
            <section class="kategori-intro" aria-labelledby="kategori-title">
                <p class="kategori-eyebrow"><i class="kategori-icon kategori-icon-directory" aria-hidden="true"></i>DIREKTORI LOKAL SUMEDANG</p>
                <h1 id="kategori-title">Kategori Potensi Lokal</h1>
                <p class="kategori-description">Pilih kategori untuk menjelajahi kekayaan wisata, rasa kuliner, dan kearifan lokal Sumedang.</p>
            </section>

            <form class="kategori-search" method="GET" action="{{ route('kategori.index') }}" role="search">
                <button type="submit" aria-label="Cari kategori"><i class="kategori-icon kategori-icon-search" aria-hidden="true"></i></button>
                <input type="search" name="q" value="{{ $query }}" maxlength="100" aria-label="Cari kategori potensi lokal" placeholder="Cari tahu Sumedang, curug, glamping..." @error('q') aria-invalid="true" aria-describedby="kategori-query-error" @enderror>
                @error('q')<p class="sr-only" role="alert" id="kategori-query-error">{{ $message }}</p>@enderror
            </form>

            <div class="kategori-filters" role="group" aria-label="Filter kategori">
                <a class="kategori-filter kategori-filter-selected" href="{{ route('kategori.index') }}" @if($query === '') aria-current="page" @endif><i class="kategori-icon kategori-icon-all" aria-hidden="true"></i>Semua (6)</a>
                <button class="kategori-filter" type="button" disabled><i class="kategori-icon kategori-icon-popular" aria-hidden="true"></i>Paling Populer</button>
                <button class="kategori-filter" type="button" disabled><i class="kategori-icon kategori-icon-sunda" aria-hidden="true"></i>Khas Sunda</button>
            </div>

            <section class="kategori-grid" aria-label="Daftar kategori potensi lokal">
                @forelse($cards as $card)
                    <x-explore.category-card :card="$card" />
                @empty
                    <p class="sr-only" role="status">Kategori tidak ditemukan untuk pencarian ini.</p>
                @endforelse
            </section>

            <section class="kategori-bino" aria-labelledby="kategori-bino-title">
                <span class="kategori-bino-symbol"><i class="kategori-icon kategori-icon-robot" aria-hidden="true"></i></span>
                <div class="kategori-bino-content">
                    <div class="kategori-bino-heading">
                        <h2 id="kategori-bino-title">Bingung Memilih?</h2>
                        <span class="kategori-ai-badge">AI</span>
                    </div>
                    <p>Bino AI siap merangkum rencana perjalanan dan rekomendasi kuliner</p>
                </div>
                <a class="kategori-bino-arrow" href="{{ route('bino-ai.index') }}" aria-label="Lihat pratinjau Bino AI"><i class="kategori-icon kategori-icon-arrow" aria-hidden="true"></i></a>
            </section>

            <section class="kategori-attribution" aria-labelledby="kategori-attribution-title">
                <h2 id="kategori-attribution-title"><i class="kategori-icon kategori-icon-attribution" aria-hidden="true"></i>PEMBERDAYAAN UMKM SUMEDANG</h2>
            </section>
        </div>

        <x-explore.home-navigation class="home-bottom-nav" active="kategori" />
    </div>
@endsection
