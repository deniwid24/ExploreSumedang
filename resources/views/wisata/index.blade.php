@extends('layouts.public')
@section('title', 'Katalog Wisata')

@section('public-header')
    <div class="hidden md:block">
        @parent
    </div>
@endsection

@section('public-footer', '')

@push('page-styles')
    @vite('resources/css/explore-wisata.css')
@endpush

@section('content')
    @php
        $chipIcons = ['wisata-alam' => 'mountain', 'curug-sungai' => 'river', 'agrowisata-edukasi' => 'education', 'situs-budaya' => 'culture'];
        $chipLabels = ['wisata-alam' => 'Wisata Alam', 'curug-sungai' => 'Curug & Sungai', 'agrowisata-edukasi' => 'Agrowisata & Edukasi', 'situs-budaya' => 'Situs Budaya'];
        $categoriesByName = $categories->groupBy(fn ($category) => \Illuminate\Support\Str::slug($category->name));
        $searchQuery = $filters['q'] === '' ? [] : ['q' => $filters['q']];
        $accountRoute = auth('web')->check() ? 'dashboard' : 'login';
    @endphp

    {!! file_get_contents(resource_path('images/wisata-catalog/icons.svg')) !!}

    <div class="wisata-catalog" @if($isPreview) aria-label="Pratinjau Figma katalog wisata" @endif>
        <header class="wisata-mobile-header">
            <a href="#wisata-query" aria-label="Ke pencarian wisata"><x-explore.wisata-icon name="header-search" /></a>
            @if(Route::has($accountRoute))
                <a href="{{ route($accountRoute) }}" class="wisata-account" aria-label="Akun"><x-explore.wisata-icon name="account" /></a>
            @else
                <span class="wisata-account" aria-label="Akun belum tersedia" aria-disabled="true"><x-explore.wisata-icon name="account" /></span>
            @endif
        </header>

        <div class="wisata-content">
            <section class="wisata-hero" aria-labelledby="catalog-title">
                <div class="wisata-hero-meta">
                    <span class="wisata-hero-badge">
                        <x-explore.wisata-icon :name="$isPreview ? 'verified' : 'all'" />
                        {{ $isPreview ? 'Contoh Destinasi Wisata' : 'Katalog Wisata Sumedang' }}
                    </span>
                    <span class="wisata-region"><x-explore.wisata-icon name="leaf" /> Tatar Pasundan</span>
                </div>
                <h1 id="catalog-title">Wisata Alam &amp; Budaya Sumedang</h1>
                <p>Jelajahi keindahan alam pegunungan, curug memukau, agrowisata, dan situs sejarah Tatar Pasundan.</p>
            </section>

            <form class="wisata-search" role="search" aria-label="Pencarian wisata" method="GET" action="{{ route('wisata.index') }}">
                <button type="submit" aria-label="Cari wisata"><x-explore.wisata-icon name="search" /></button>
                <label class="sr-only" for="wisata-query">Nama wisata</label>
                <input id="wisata-query" name="q" type="search" maxlength="100" value="{{ $filters['q'] }}" placeholder="Cari destinasi wisata, curug, bukit..." @error('q') aria-invalid="true" aria-describedby="wisata-query-error" @enderror>
                @if($filters['category'] !== '')<input type="hidden" name="category" value="{{ $filters['category'] }}">@endif
            </form>
            @error('q')<p class="wisata-error" id="wisata-query-error">{{ $message }}</p>@enderror
            @error('category')<p class="wisata-error">{{ $message }}</p>@enderror
            @error('page')<p class="wisata-error">{{ $message }}</p>@enderror

            <nav class="wisata-chips" aria-label="Filter kategori wisata">
                <a href="{{ route('wisata.index', $searchQuery + ($isPreview ? ['preview' => 'figma'] : [])) }}"
                    @if($filters['category'] === '') aria-current="true" @endif><x-explore.wisata-icon name="all" />Semua</a>
                @foreach($chipLabels as $key => $label)
                    @php($matching = $categoriesByName->get($key, collect()))
                    @if($matching->count() === 1)
                        @php($category = $matching->first())
                        <a href="{{ route('wisata.index', $searchQuery + ['category' => $category->slug]) }}"
                            @if($filters['category'] === $category->slug) aria-current="true" @endif><x-explore.wisata-icon :name="$chipIcons[$key]" />{{ $label }}</a>
                    @else
                        <button type="button" @class(['wisata-chip-unavailable' => ! $isPreview]) disabled><x-explore.wisata-icon :name="$chipIcons[$key]" />{{ $label }}</button>
                    @endif
                @endforeach
                @foreach($categories as $category)
                    @php($labelKey = \Illuminate\Support\Str::slug($category->name))
                    @continue(isset($chipLabels[$labelKey]) && $categoriesByName->get($labelKey)->count() === 1)
                    <a href="{{ route('wisata.index', $searchQuery + ['category' => $category->slug]) }}"
                        @if($filters['category'] === $category->slug) aria-current="true" @endif>{{ $category->name }}</a>
                @endforeach
            </nav>

            <section aria-label="Hasil pencarian wisata">
                <div class="wisata-results">
                    @if($isPreview)
                        <h2>Menampilkan <strong>6</strong> destinasi unggulan</h2>
                        <span><x-explore.wisata-icon name="sort" /> Rekomendasi</span>
                    @else
                        <h2><strong>{{ number_format($destinations->total(), 0, ',', '.') }}</strong> destinasi tersedia</h2>
                        <span><x-explore.wisata-icon name="sort" /> Publikasi terbaru</span>
                    @endif
                </div>

                @if($isPreview)
                    @include('wisata.figma-cards')
                @elseif($destinations->isEmpty())
                    <x-explore.empty-state :filtered="$filters['q'] !== '' || $filters['category'] !== ''" />
                @else
                    <div class="wisata-grid">
                        @foreach($destinations as $destination)
                            <x-explore.destination-card :destination="$destination" />
                        @endforeach
                    </div>
                    @if($destinations->hasPages())
                        <x-explore.pagination :paginator="$destinations" />
                    @endif
                @endif
            </section>

            <aside class="wisata-ai" aria-labelledby="wisata-ai-title">
                <span class="wisata-ai-icon"><x-explore.wisata-icon name="robot" /></span>
                <div>
                    <h2 id="wisata-ai-title">Bingung pilih rute wisata?</h2>
                    <p>Lihat pratinjau asisten perjalanan Bino AI</p>
                </div>
                <a href="{{ route('bino-ai.index') }}">Tanya AI</a>
            </aside>
        </div>

        <nav class="wisata-mobile-nav" aria-label="Navigasi wisata mobile">
            <a href="{{ route('home') }}"><x-explore.wisata-icon name="home" />Beranda</a>
            <a href="{{ route('kategori.index') }}"><x-explore.wisata-icon name="category" />Kategori</a>
            <a href="{{ route('bino-ai.index') }}"><img class="es-bino-mobile-nav-icon" src="{{ asset('images/bino-ai/bino-ai.png') }}" alt="Bino AI">Bino AI</a>
            <a href="{{ route('about.index') }}"><x-explore.wisata-icon name="about" />Tentang</a>
        </nav>
    </div>
@endsection
