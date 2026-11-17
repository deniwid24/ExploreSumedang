@extends('layouts.public')
@section('title', 'Katalog Wisata')
@section('content')
    <section class="border-b border-primary/10 bg-primary/5 py-12 sm:py-16" aria-labelledby="catalog-title">
        <div class="explore-container">
            <nav aria-label="Breadcrumb" class="mb-7 text-xs text-ink/65"><a href="{{ route('home') }}" class="hover:text-primary">Beranda</a><span class="mx-3" aria-hidden="true">/</span><span aria-current="page">Wisata</span></nav>
            <p class="eyebrow text-primary">Rencanakan cerita berikutnya</p>
            <h1 id="catalog-title" class="mt-4 text-3xl font-semibold tracking-tight sm:text-5xl">Jelajahi wisata Sumedang<span class="text-accent">.</span></h1>
            <p class="mt-5 max-w-2xl text-sm leading-7 text-ink/65">Temukan inspirasi dari destinasi yang telah dipublikasikan. Gunakan nama dan kategori untuk mempersempit pilihan perjalananmu.</p>
        </div>
    </section>
    <section class="explore-container py-10 sm:py-14" aria-label="Hasil pencarian wisata">
        <div class="rounded-2xl border border-primary/10 bg-white p-5 sm:p-7"><x-explore.search-form :categories="$categories" :filters="$filters" />
            @error('page')<p class="mt-3 text-sm text-red-700">{{ $message }}</p>@enderror
        </div>
        <div class="my-7 flex flex-wrap items-center justify-between gap-3"><h2 class="text-base font-semibold">{{ number_format($destinations->total()) }} destinasi tersedia</h2>
            @if(($filters['q'] ?? '') !== '' || ($filters['category'] ?? '') !== '')<a class="text-sm font-medium text-primary underline decoration-secondary underline-offset-4" href="{{ route('wisata.index') }}">Reset filter</a>@endif
            <span class="text-xs text-ink/60">Urutan publikasi terbaru</span>
        </div>
        @if($destinations->isEmpty())
            <x-explore.empty-state :filtered="($filters['q'] ?? '') !== '' || ($filters['category'] ?? '') !== ''" />
        @else
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">@foreach($destinations as $destination)<x-explore.destination-card :destination="$destination" />@endforeach</div>
        @endif
        <x-explore.pagination :paginator="$destinations" />
    </section>
@endsection
