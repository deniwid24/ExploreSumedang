@extends('layouts.public')

@section('title', 'Beranda')
@section('public-header', '')
@section('public-footer', '')

@push('page-styles')
    @vite('resources/css/explore-home.css')
@endpush

@section('content')
    @php
        $quickCategories = [
            ['label' => 'Kuliner', 'icon' => 'kuliner', 'catalog' => 'umkm'],
            ['label' => 'Wisata', 'icon' => 'wisata', 'catalog' => 'wisata'],
            ['label' => 'Kerajinan', 'icon' => 'kerajinan', 'catalog' => 'umkm'],
            ['label' => 'Oleh-Oleh', 'icon' => 'oleh', 'catalog' => 'umkm'],
            ['label' => 'Penginapan', 'icon' => null, 'catalog' => 'wisata'],
            ['label' => 'Jasa Lokal', 'icon' => null, 'catalog' => 'umkm'],
        ];
        $signedIn = auth('web')->check();
        $accountRoute = $signedIn ? 'dashboard' : 'login';
        $promotionRoute = $signedIn ? 'dashboard' : 'register';
    @endphp

    <div class="home-frame" id="beranda">
        <header class="home-header">
            <x-explore.home-navigation class="home-header-nav" />
            <x-explore.desktop-navigation class="col-start-2 justify-self-center" />
            <a class="home-account" @if(Route::has($accountRoute)) href="{{ route($accountRoute) }}" @else aria-disabled="true" @endif aria-label="Akun">
                <i class="home-icon home-icon-account" aria-hidden="true"></i>
            </a>
        </header>

        <form class="home-search" method="GET" action="{{ route('wisata.index') }}" role="search">
            <button class="home-search-submit" type="submit" aria-label="Cari wisata"><i class="home-icon home-icon-search" aria-hidden="true"></i></button>
            <input id="home-query" type="search" name="q" maxlength="100" aria-label="Cari wisata" placeholder="Cari wisata, kuliner, kerajinan...">
            <a class="home-filter" href="#kategori" aria-label="Filter kategori"><i class="home-icon home-icon-filter" aria-hidden="true"></i></a>
        </form>

        <section class="home-hero home-inset" aria-labelledby="hero-title">
            <span class="home-hero-badge"><i class="home-icon home-icon-spark" aria-hidden="true"></i>ASISTEN CERDAS</span>
            <h1 id="hero-title">Jelajahi Pesona Sumedang</h1>
            <p>Temukan keindahan alam pegunungan,<br>kuliner tahu &amp; seafood, serta kerajinan...</p>
            <a class="home-ai-button" href="{{ route('bino-ai.index') }}">Tanya Bino AI<i class="home-icon home-icon-arrow" aria-hidden="true"></i></a>
        </section>

        <section class="home-categories" id="kategori" aria-labelledby="categories-title">
            <div class="home-category-heading home-inset">
                <h2 id="categories-title">Kategori Cepat</h2>
                <a href="{{ route('wisata.index') }}" class="lg:hidden">Semua (6)</a>
                <a href="{{ route('kategori.index') }}" class="hidden lg:inline">Semua (6)</a>
            </div>
            <div class="home-category-list">
                @foreach($quickCategories as $item)
                    @php
                        $type = $item['catalog'] === 'wisata' ? 'destination' : 'umkm';
                        $category = $categories->first(fn ($category) => $category->type === $type
                            && ($category->slug === \Illuminate\Support\Str::slug($item['label'])
                                || strcasecmp($category->name, $item['label']) === 0));
                    @endphp
                    <a @class(['home-category', 'home-category-selected' => $loop->first])
                        href="{{ route($item['catalog'].'.index', $category ? ['category' => $category->slug] : []) }}">
                        @if($item['icon'])<i class="home-icon home-icon-{{ $item['icon'] }}" aria-hidden="true"></i>@endif
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </div>
        </section>

        <section class="home-promotion home-inset" aria-labelledby="promotion-title">
            <div>
                <span class="home-promotion-badge">UMKM Naik Kelas</span>
                <h2 id="promotion-title">Ingin Usaha Anda Lebih<br>Terkenal?</h2>
                <p>Promosikan kuliner, wisata &amp; toko</p>
            </div>
            <a class="home-register" @if(Route::has($promotionRoute)) href="{{ route($promotionRoute) }}" @else aria-disabled="true" @endif>Daftar<i class="home-icon home-icon-chevron" aria-hidden="true"></i></a>
        </section>

        <section class="home-recommendations home-inset" aria-labelledby="recommendations-title">
            <h2 id="recommendations-title">Rekomendasi &amp; Terfavorit</h2>
            <p>Pilihan unggulan warga dan wisatawan</p>
            @unless($cards->contains(fn ($card) => $card['record'] !== null))
                <p class="sr-only">Belum ada rekomendasi yang dipublikasikan.</p>
            @endunless
            <div class="home-card-grid">
                @foreach($cards as $card)
                    <x-explore.home-card :record="$card['record']" :photo="$card['photo']" />
                @endforeach
            </div>
        </section>

        <aside class="home-fact home-inset" id="tentang" aria-labelledby="fact-title">
            <span class="home-fact-icon"><i class="home-icon home-icon-lamp" aria-hidden="true"></i></span>
            <div>
                <h2 id="fact-title">Tahukah Anda?</h2>
                <p>Kelezatan Tahu Sumedang berasal dari kualitas air mata air vulkanik Gunung Tampomas yang kaya mineral alami!</p>
            </div>
        </aside>

        <x-explore.home-navigation class="home-bottom-nav" />
    </div>
@endsection
