@extends('layouts.public')

@section('title', 'Penginapan, Glamping & Villa Sumedang')

@section('public-header')
    <div class="hidden md:block">
        @parent
    </div>
@endsection

@section('public-footer', '')

@push('page-styles')
    @vite('resources/css/explore-penginapan.css')
@endpush

@section('content')
    @php
        $accountRoute = auth('web')->check() ? 'dashboard' : 'login';
        $categoryQuery = ['category' => $filters['category']];
        $allQuery = $categoryQuery + ($filters['q'] === '' ? [] : ['q' => $filters['q']]) + ($isPreview ? ['preview' => 'figma'] : []);
    @endphp

    {!! file_get_contents(resource_path('images/penginapan-catalog/icons.svg')) !!}

    <div class="penginapan-catalog" @if($isPreview) aria-label="Pratinjau Figma katalog penginapan" @endif>
        <header class="penginapan-mobile-header">
            <a href="#penginapan-query" aria-label="Ke pencarian penginapan"><x-explore.penginapan-icon name="header-search" /></a>
            @if(Route::has($accountRoute))
                <a href="{{ route($accountRoute) }}" class="penginapan-account" aria-label="Akun"><x-explore.penginapan-icon name="account" /></a>
            @else
                <span class="penginapan-account" aria-label="Akun belum tersedia" aria-disabled="true"><x-explore.penginapan-icon name="account" /></span>
            @endif
        </header>

        <section class="penginapan-hero" aria-labelledby="catalog-title">
            <x-explore.penginapan-icon name="hero-decoration" class="penginapan-hero-decoration" />
            <div class="penginapan-inset penginapan-hero-content">
                <span class="penginapan-hero-badge">
                    @if($isPreview)<x-explore.penginapan-icon name="verified" />@endif
                    {{ $isPreview ? 'Contoh Penginapan' : 'Katalog Penginapan' }}
                </span>
                <h1 id="catalog-title">Penginapan, Glamping &amp; Villa Sumedang</h1>
                <p>Temukan peristirahatan nyaman di kaki bukit, tepi sungai alami, dan pusat kota Sumedang.</p>

                <form class="penginapan-search" role="search" aria-label="Pencarian penginapan" method="GET" action="{{ route('wisata.index') }}">
                    <input type="hidden" name="category" value="{{ $filters['category'] }}">
                    <button type="submit" class="penginapan-search-submit" aria-label="Cari penginapan"><x-explore.penginapan-icon name="search" /></button>
                    <label class="sr-only" for="penginapan-query">Nama penginapan</label>
                    <input id="penginapan-query" name="q" type="search" maxlength="100" value="{{ $filters['q'] }}" placeholder="Cari resor, glamping, villa…" @error('q') aria-invalid="true" aria-describedby="penginapan-query-error" @enderror>
                    <button type="button" class="penginapan-search-filter" disabled aria-label="Filter lanjutan belum tersedia"><x-explore.penginapan-icon name="filter" /></button>
                </form>
                @error('q')<p class="penginapan-error" id="penginapan-query-error">{{ $message }}</p>@enderror
                @error('category')<p class="penginapan-error">{{ $message }}</p>@enderror
                @error('page')<p class="penginapan-error">{{ $message }}</p>@enderror
            </div>
        </section>

        <nav class="penginapan-chips" aria-label="Filter jenis penginapan">
            <a href="{{ route('wisata.index', $allQuery) }}" aria-current="true">Semua</a>
            @foreach(['Glamping Riverside', 'Villa Keluarga', 'Hotel Kota', 'Resor Alam'] as $type)
                <button type="button" @class(['penginapan-chip-unavailable' => ! $isPreview]) disabled aria-label="{{ $type }} — filter belum tersedia">{{ $type }}</button>
            @endforeach
        </nav>

        <div class="penginapan-inset">
            <section aria-label="Hasil pencarian penginapan">
                @if($isPreview)
                    @include('wisata.penginapan-figma-cards')
                @elseif($destinations->isEmpty())
                    <div class="penginapan-empty">
                        @if($filters['q'] !== '')
                            <h2>Penginapan tidak ditemukan</h2>
                            <a href="{{ route('wisata.index', $categoryQuery) }}">Reset pencarian</a>
                        @else
                            <h2>Belum ada penginapan yang dipublikasikan</h2>
                        @endif
                    </div>
                @else
                    <div class="penginapan-grid">
                        @foreach($destinations as $destination)
                            <x-explore.penginapan-card :destination="$destination" />
                        @endforeach
                    </div>
                    @if($destinations->hasPages())
                        <x-explore.pagination :paginator="$destinations" />
                    @endif
                @endif
            </section>

            <aside class="penginapan-ai" aria-labelledby="penginapan-ai-title">
                <span class="penginapan-ai-icon"><x-explore.penginapan-icon name="robot" /></span>
                <div>
                    <h2 id="penginapan-ai-title">Bingung pilih penginapan?</h2>
                    <p>Lihat pratinjau asisten perjalanan Bino AI.</p>
                </div>
                <a href="{{ route('bino-ai.index') }}">Tanya Bino</a>
            </aside>
        </div>

        <nav class="penginapan-mobile-nav" aria-label="Navigasi penginapan mobile">
            <a href="{{ route('home') }}"><x-explore.penginapan-icon name="home" />Beranda</a>
            <a href="{{ route('kategori.index') }}"><x-explore.penginapan-icon name="category" />Kategori</a>
            <a href="{{ route('bino-ai.index') }}"><img class="es-bino-mobile-nav-icon" src="{{ asset('images/bino-ai/bino-ai.png') }}" alt="Bino AI">Bino AI</a>
            <a href="{{ route('about.index') }}"><x-explore.penginapan-icon name="about" />Tentang</a>
        </nav>
    </div>
@endsection
