@extends('layouts.public')
@section('title', 'Katalog UMKM')
@section('content')
    <section class="border-b border-primary/10 bg-primary/5 py-12 sm:py-16" aria-labelledby="catalog-title">
        <div class="explore-container">
            <nav aria-label="Breadcrumb" class="mb-7 flex gap-3 text-xs text-ink/65">
                <a href="{{ route('home') }}" class="hover:text-primary">Beranda</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">UMKM</span>
            </nav>
            <h1 id="catalog-title" class="text-3xl font-semibold tracking-tight sm:text-5xl">Jelajahi UMKM Sumedang<span class="text-accent">.</span></h1>
            <p class="mt-5 max-w-2xl text-sm leading-7 text-ink/65">Temukan usaha lokal berdasarkan nama atau kategori.</p>
        </div>
    </section>
    <section class="explore-container py-10 sm:py-14" aria-label="Hasil pencarian UMKM">
        <div class="rounded-2xl border border-primary/10 bg-white p-5 sm:p-7">
            <x-explore.search-form :categories="$categories" :filters="$filters" prefix="umkm" catalog-route="umkm.index" search-label="Nama usaha" search-placeholder="Cari nama usaha" search-button="Cari UMKM" aria-label="Pencarian UMKM" />
            @error('page')<p class="mt-3 text-sm text-red-700">{{ $message }}</p>@enderror
        </div>
        @php($filtered = $filters['q'] !== '' || $filters['category'] !== '')
        <div class="my-7 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-base font-semibold">{{ number_format($businesses->total()) }} usaha tersedia</h2>
            @if($filtered)
                <a href="{{ route('umkm.index') }}" class="text-sm font-medium text-primary underline decoration-secondary underline-offset-4">Reset filter</a>
            @endif
        </div>
        @if($businesses->isEmpty())
            <x-explore.empty-state :filtered="$filtered" catalog-route="umkm.index"
                filtered-title="UMKM tidak ditemukan" empty-title="Belum ada UMKM yang dipublikasikan"
                filtered-message="Coba nama usaha lain atau pilih kategori berbeda."
                empty-message="Kunjungi kembali halaman ini untuk melihat usaha lokal yang tersedia." />
        @else
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach($businesses as $business)
                    <x-explore.umkm-card :business="$business" />
                @endforeach
            </div>
        @endif
        <x-explore.pagination :paginator="$businesses" />
    </section>
@endsection
