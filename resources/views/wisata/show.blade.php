@extends('layouts.public-v2')
@section('back-url', route('wisata.index'))
@section('back-label', 'Kembali ke katalog wisata')
@section('title', $destination->name)
@section('content')
    <article class="explore-container py-9 sm:py-14">
        <nav aria-label="Breadcrumb" class="flex flex-wrap gap-3 text-xs text-ink/65"><a href="{{ route('home') }}" class="hover:text-primary">Beranda</a><span aria-hidden="true">/</span><a href="{{ route('wisata.index') }}" class="hover:text-primary">Wisata</a><span aria-hidden="true">/</span><span aria-current="page">Detail wisata</span></nav>
        <header class="py-8 sm:py-10">
            <div class="flex flex-wrap items-center gap-3"><a href="{{ route('wisata.index', ['category' => $destination->category->slug]) }}" class="rounded-full bg-primary/10 px-4 py-1.5 text-xs font-semibold text-primary">{{ $destination->category->name }}</a>@if($destination->is_demo)<span class="rounded-full bg-secondary/20 px-4 py-1.5 text-xs font-semibold">Data contoh</span>@endif</div>
            <h1 class="mt-5 max-w-4xl break-words text-3xl font-semibold leading-tight tracking-tight sm:text-5xl">{{ $destination->name }}</h1>
            @if($destination->summary)<p class="mt-5 max-w-3xl text-base leading-8 text-ink/65">{{ $destination->summary }}</p>@endif
            @if($destination->is_demo)<p class="mt-5 rounded-xl border border-secondary/40 bg-secondary/10 p-4 text-sm leading-7">Data contoh untuk demonstrasi proyek UAS. Informasi ini bukan panduan operasional destinasi nyata.</p>@endif
        </header>
        @php($gallery = $destination->images->filter(fn ($image) => $image->public_url !== null))
        <section aria-label="Galeri foto wisata">
            @if($gallery->isNotEmpty())
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($gallery as $image)
                        <figure class="overflow-hidden rounded-2xl border border-primary/10 bg-white"><a href="{{ $image->public_url }}" target="_blank" rel="noopener noreferrer" class="block"><img src="{{ $image->public_url }}" alt="{{ $image->alt_text ?: $destination->name }}" width="800" height="600" loading="{{ $loop->first ? 'eager' : 'lazy' }}" class="aspect-[4/3] w-full object-cover"></a>@if($image->caption)<figcaption class="px-4 py-3 text-xs leading-6 text-ink/65">{{ $image->caption }}</figcaption>@endif</figure>
                    @endforeach
                </div>
            @else
                <div class="relative overflow-hidden rounded-3xl"><x-explore.landscape class="max-h-96 w-full object-cover" /><span class="demo-label absolute bottom-5 right-5">Ilustrasi pengganti · Foto belum tersedia</span></div>
            @endif
        </section>
        <div class="grid items-start gap-8 py-10 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)] lg:gap-12">
            <section aria-labelledby="description-title"><p class="eyebrow text-primary">Kenali tempatnya</p><h2 id="description-title" class="mt-3 text-2xl font-semibold">Tentang destinasi</h2><p class="mt-5 whitespace-pre-line break-words text-base leading-8 text-ink/75">{{ $destination->description }}</p></section>
            <aside class="space-y-7 rounded-2xl border border-primary/15 bg-white p-6 sm:p-8" aria-label="Informasi kunjungan">
                <section>
                    <h2 class="text-lg font-semibold">Informasi tiket</h2>
                    <p class="mt-3 text-xl font-semibold text-primary">
                        @if($destination->ticket_price === null)
                            Belum tersedia
                        @elseif((float) $destination->ticket_price === 0.0)
                            Gratis
                        @else
                            Rp {{ number_format((float) $destination->ticket_price, str_ends_with($destination->ticket_price, '.00') ? 0 : 2, ',', '.') }}
                        @endif
                    </p>
                    <p class="mt-2 text-xs leading-6 text-ink/60">Konfirmasi informasi terbaru dengan pengelola sebelum berkunjung.</p>
                </section>
                <section class="border-t border-primary/10 pt-6"><h2 class="mb-3 text-lg font-semibold">Jadwal kunjungan</h2><x-explore.opening-hours :hours="$destination->opening_hours" /></section>
                <section class="border-t border-primary/10 pt-6"><h2 class="text-lg font-semibold">Lokasi</h2><p class="mt-3 whitespace-pre-line text-sm leading-7 text-ink/65">{{ $destination->address }}</p><p class="mt-2 text-sm font-medium">{{ $destination->district }}</p>
                    @if($destination->latitude !== null && $destination->longitude !== null)
                        <a href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode($destination->latitude.','.$destination->longitude) }}" target="_blank" rel="noopener noreferrer" class="mt-5 inline-flex rounded-full bg-primary px-5 py-3 text-sm font-semibold text-white hover:bg-ink">Lihat di Google Maps <span class="ml-3" aria-hidden="true">↗</span></a>
                    @else<p class="mt-3 text-xs leading-6 text-ink/60">Koordinat belum tersedia.</p>@endif
                </section>
            </aside>
        </div>
        <a href="{{ route('wisata.index') }}" class="mb-5 inline-flex text-sm font-semibold text-primary underline decoration-secondary underline-offset-8">← Kembali ke katalog wisata</a>
    </article>
@endsection
