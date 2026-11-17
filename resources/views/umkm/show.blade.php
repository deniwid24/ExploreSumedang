@extends('layouts.public')
@section('title'){{ $business->name }}@endsection
@section('content')
    @php
        $gallery = $business->images->filter(fn ($image) => $image->public_url !== null);
        $cover = $gallery->first();
        $whatsapp = $business->whatsapp_url;
        $maps = $business->maps_url;
        $website = $business->public_website_url;
    @endphp
    <article class="explore-container py-9 sm:py-14">
        <nav aria-label="Breadcrumb" class="flex flex-wrap gap-3 text-xs text-ink/65">
            <a href="{{ route('home') }}" class="hover:text-primary">Beranda</a><span aria-hidden="true">/</span>
            <a href="{{ route('umkm.index') }}" class="hover:text-primary">UMKM</a><span aria-hidden="true">/</span>
            <span aria-current="page">Detail UMKM</span>
        </nav>
        <header class="py-8 sm:py-10">
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('umkm.index', ['category' => $business->category->slug]) }}" class="rounded-full bg-primary/10 px-4 py-1.5 text-xs font-semibold text-primary">{{ $business->category->name }}</a>
                @if($business->is_demo)<span class="rounded-full bg-secondary/20 px-4 py-1.5 text-xs font-semibold">Data contoh</span>@endif
            </div>
            <h1 class="mt-5 max-w-4xl break-words text-3xl font-semibold leading-tight tracking-tight sm:text-5xl">{{ $business->name }}</h1>
            @if($business->summary)<p class="mt-5 max-w-3xl break-words text-base leading-8 text-ink/65">{{ $business->summary }}</p>@endif
        </header>

        @if($cover)
            <figure class="overflow-hidden rounded-3xl border border-primary/10 bg-white">
                <a href="{{ $cover->public_url }}" class="block">
                    <img src="{{ $cover->public_url }}" alt="{{ $cover->alt_text ?: $business->name }}" width="1200" height="675" class="aspect-[16/9] max-h-[32rem] w-full object-cover">
                </a>
                @if($cover->caption)<figcaption class="break-words px-4 py-3 text-sm text-ink/65">{{ $cover->caption }}</figcaption>@endif
            </figure>
        @else
            <div class="relative overflow-hidden rounded-3xl">
                <x-explore.craft class="max-h-96 w-full object-cover" />
                <span class="demo-label absolute bottom-5 right-5">Ilustrasi pengganti · Foto belum tersedia</span>
            </div>
        @endif

        <div class="grid items-start gap-8 py-10 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)] lg:gap-12">
            <section aria-labelledby="description-title">
                <h2 id="description-title" class="text-2xl font-semibold">Tentang usaha</h2>
                <p class="mt-5 whitespace-pre-line break-words text-base leading-8 text-ink/75">{{ $business->description }}</p>
                @if($gallery->count() > 1)
                    <h3 class="mt-8 text-xl font-semibold">Galeri foto</h3>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        @foreach($gallery->skip(1) as $image)
                            <figure class="overflow-hidden rounded-2xl border border-primary/10 bg-white">
                                <a href="{{ $image->public_url }}" class="block">
                                    <img src="{{ $image->public_url }}" alt="{{ $image->alt_text ?: $business->name }}" width="640" height="480" loading="lazy" class="aspect-[4/3] w-full object-cover">
                                </a>
                                @if($image->caption)<figcaption class="break-words px-4 py-3 text-sm text-ink/65">{{ $image->caption }}</figcaption>@endif
                            </figure>
                        @endforeach
                    </div>
                @endif
            </section>
            <aside class="divide-y divide-primary/10 rounded-2xl border border-primary/15 bg-white px-6 sm:px-8" aria-label="Informasi usaha">
                <section class="py-6">
                    <h2 class="text-lg font-semibold">Lokasi</h2>
                    <p class="mt-3 whitespace-pre-line break-words text-sm leading-7 text-ink/65">{{ $business->address }}</p>
                    <p class="mt-2 break-words text-sm font-medium">{{ $business->district }}</p>
                    @if($maps)
                        <a href="{{ $maps }}" target="_blank" rel="noopener noreferrer" class="mt-4 inline-block text-sm font-semibold text-primary underline underline-offset-4">Lihat di Google Maps</a>
                    @endif
                </section>
                @if($business->contact_phone || $website)
                    <section class="py-6">
                        <h2 class="text-lg font-semibold">Kontak</h2>
                        @if($business->contact_phone)<p class="mt-3 break-words text-sm text-ink/65">{{ $business->contact_phone }}</p>@endif
                        <div class="mt-4 flex flex-wrap items-center gap-4">
                            @if($whatsapp)
                                <a href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer" class="inline-flex rounded-full bg-primary px-5 py-3 text-sm font-semibold text-white hover:bg-ink">Hubungi via WhatsApp</a>
                            @endif
                            @if($website)
                                <a href="{{ $website }}" target="_blank" rel="noopener noreferrer" class="text-sm font-semibold text-primary underline underline-offset-4">Situs usaha</a>
                            @endif
                        </div>
                    </section>
                @endif
                @if($business->opening_hours)
                    <section class="py-6">
                        <h2 class="mb-3 text-lg font-semibold">Jam operasional</h2>
                        <x-explore.opening-hours :hours="$business->opening_hours" />
                    </section>
                @endif
            </aside>
        </div>
        <a href="{{ route('umkm.index') }}" class="mb-5 inline-flex text-sm font-semibold text-primary underline decoration-secondary underline-offset-8">← Kembali ke katalog UMKM</a>
    </article>
@endsection
