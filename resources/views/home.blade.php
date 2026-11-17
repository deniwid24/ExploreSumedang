@extends('layouts.public')

@section('title', 'Beranda')

@section('content')
    <section aria-labelledby="hero-title" class="overflow-hidden pb-12 pt-10 sm:pt-16 lg:pb-16">
        <div class="explore-container">
            <div class="grid items-center gap-10 lg:grid-cols-2 lg:gap-14">
                <div class="py-2 lg:py-8">
                    <p class="eyebrow flex items-center gap-3 text-primary"><span class="h-px w-8 bg-secondary" aria-hidden="true"></span>Lebih dekat dengan Sumedang</p>
                    <h1 id="hero-title" class="mt-6 text-4xl font-semibold leading-[1.2] tracking-tight sm:text-5xl lg:text-6xl">Perjalanan kecil,<br>cerita <span class="text-primary">luar biasa<span class="text-accent">.</span></span></h1>
                    <p class="mt-6 max-w-md text-base leading-8 text-ink/70">Dari hijaunya perbukitan hingga hangatnya karya lokal. Temukan inspirasi perjalananmu dan kenali sisi lain Kabupaten Sumedang.</p>
                    <div class="mt-8 flex flex-wrap items-center gap-5">
                        <a href="#wisata" class="rounded-full bg-primary px-6 py-3.5 text-sm font-semibold text-white transition-colors hover:bg-ink">Jelajahi wisata <span class="ml-5" aria-hidden="true">↗</span></a>
                        <a href="#umkm" class="text-sm font-semibold text-primary underline decoration-secondary decoration-2 underline-offset-8">Kenali UMKM lokal</a>
                    </div>
                    <p class="mt-9 flex items-center gap-2 text-xs text-ink/60"><span class="size-2 rounded-full bg-accent" aria-hidden="true"></span>Prototipe UAS · Konten contoh / dummy</p>
                </div>
                <div class="relative pb-6 pl-4 sm:pl-8">
                    <div class="absolute bottom-0 left-0 right-8 top-8 rounded-[2rem] border border-secondary/60" aria-hidden="true"></div>
                    <div class="relative overflow-hidden rounded-[2rem] bg-primary">
                        <x-explore.landscape class="aspect-[5/4] w-full object-cover" />
                        <div class="absolute inset-0 bg-linear-to-t from-ink/80 via-transparent to-transparent" aria-hidden="true"></div>
                        <span class="demo-label absolute left-5 top-5">Ilustrasi dummy</span>
                        <div class="absolute bottom-7 left-7 right-7 text-white"><p class="eyebrow text-secondary">Ruang untuk bernapas</p><p class="mt-2 font-heading text-2xl font-medium">Ada cerita di balik setiap bukit.</p><p class="mt-2 text-xs text-white/75">Alam, budaya, dan perjalanan yang bermakna.</p></div>
                    </div>
                </div>
            </div>
            <section aria-labelledby="search-title" aria-describedby="search-note" class="relative mt-8 rounded-2xl border border-primary/10 bg-white p-5 shadow-xl shadow-primary/5 sm:p-7 lg:mt-12">
                <div class="mb-5 flex flex-wrap items-center justify-between gap-2"><h2 id="search-title" class="text-base font-semibold">Mau menjelajah ke mana?</h2><span class="rounded-full bg-secondary/15 px-3 py-1 text-xs text-ink">Pratinjau pencarian</span></div>
                <div class="grid gap-4 md:grid-cols-[2fr_1fr_auto]">
                    <div><label for="preview-query" class="mb-2 block text-xs font-semibold">Destinasi atau usaha lokal</label><input id="preview-query" type="search" disabled placeholder="Cari wisata, kuliner, atau kerajinan" class="w-full rounded-xl border border-primary/15 bg-background px-4 py-3 text-sm placeholder:text-ink/55 disabled:cursor-not-allowed"></div>
                    <div><label for="preview-category" class="mb-2 block text-xs font-semibold">Kategori</label><select id="preview-category" disabled class="w-full rounded-xl border border-primary/15 bg-background px-4 py-3 text-sm disabled:cursor-not-allowed"><option>Semua kategori</option></select></div>
                    <button type="button" disabled class="self-end rounded-xl bg-primary/15 px-8 py-3 text-sm font-semibold text-primary disabled:cursor-not-allowed">Cari <span aria-hidden="true">↗</span></button>
                </div>
                <p id="search-note" class="mt-3 text-xs leading-6 text-ink/65">Pencarian belum aktif pada tahap fondasi. Jelajahi kartu dummy di bawah untuk melihat gambaran kontennya.</p>
            </section>
        </div>
    </section>

    <section id="wisata" aria-labelledby="wisata-title" class="py-12 sm:py-16">
        <div class="explore-container">
            <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end"><div><p class="eyebrow text-primary">Temukan sudut favoritmu</p><h2 id="wisata-title" class="mt-3 text-3xl font-semibold tracking-tight sm:text-4xl">Inspirasi wisata unggulan</h2></div><p class="max-w-xs text-sm leading-7 text-ink/65">Pilihan contoh untuk membayangkan perjalanan berikutnya. Semua kartu adalah dummy.</p></div>
            @php
                $destinations = [
                    ['name' => 'Bukit Senja', 'category' => 'Alam & panorama', 'description' => 'Gambaran perjalanan santai dengan lanskap perbukitan yang menenangkan.', 'style' => ''],
                    ['name' => 'Lembah Teduh', 'category' => 'Ruang terbuka', 'description' => 'Inspirasi rehat sejenak, menikmati suasana hijau bersama orang terdekat.', 'style' => 'hue-rotate-15'],
                    ['name' => 'Jejak Kampung', 'category' => 'Budaya & cerita', 'description' => 'Konsep pengalaman mengenal suasana kampung dan cerita keseharian lokal.', 'style' => 'sepia-[0.35]'],
                ];
            @endphp
            <div class="mt-8 grid gap-6 md:grid-cols-3">
                @foreach($destinations as $destination)
                    <article class="overflow-hidden rounded-2xl border border-primary/10 bg-white">
                        <div class="relative overflow-hidden"><x-explore.landscape class="aspect-[16/10] w-full {{ $destination['style'] }}" /><span class="demo-label absolute left-4 top-4">Wisata dummy</span></div>
                        <div class="p-6"><p class="text-xs font-medium text-primary">{{ $destination['category'] }}</p><h3 class="mt-2 text-xl font-semibold">{{ $destination['name'] }}</h3><p class="mt-3 text-sm leading-7 text-ink/65">{{ $destination['description'] }}</p><p class="mt-5 border-t border-primary/10 pt-4 text-xs text-ink/55">Contoh fiktif · Detail belum tersedia</p></div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section id="umkm" aria-labelledby="umkm-title" class="my-6 bg-primary/[0.045] py-14 sm:py-20">
        <div class="explore-container">
            <div class="grid items-end gap-6 md:grid-cols-2"><div><p class="eyebrow text-primary">Dari tangan lokal, untuk kita</p><h2 id="umkm-title" class="mt-3 text-3xl font-semibold tracking-tight sm:text-4xl">Karya lokal.<br>Cerita yang layak dikenal.</h2></div><p class="max-w-md text-sm leading-7 text-ink/65 md:justify-self-end">Kenali ragam inspirasi kuliner dan kerajinan. Nama usaha berikut merupakan dummy, bukan daftar usaha terverifikasi.</p></div>
            <div class="mt-9 grid gap-6 md:grid-cols-2">
                @foreach([
                    ['name' => 'Dapur Rasa Lokal', 'category' => 'Kuliner', 'description' => 'Contoh usaha kuliner rumahan dengan sajian hangat untuk melengkapi perjalanan.', 'style' => 'sepia-[0.25]'],
                    ['name' => 'Anyam Cerita', 'category' => 'Kerajinan', 'description' => 'Contoh usaha kerajinan yang mengangkat ketelitian tangan dan kreativitas lokal.', 'style' => ''],
                ] as $business)
                    <article class="grid overflow-hidden rounded-2xl border border-primary/10 bg-white sm:grid-cols-[2fr_3fr] md:grid-cols-1 lg:grid-cols-[2fr_3fr]">
                        <div class="relative h-full min-h-48 bg-secondary/15"><x-explore.craft class="h-full w-full object-cover {{ $business['style'] }}" /><span class="demo-label absolute left-4 top-4">UMKM dummy</span></div>
                        <div class="p-6"><p class="text-xs font-semibold text-primary">{{ $business['category'] }}</p><h3 class="mt-2 text-xl font-semibold">{{ $business['name'] }}</h3><p class="mt-3 text-sm leading-7 text-ink/65">{{ $business['description'] }}</p><p class="mt-5 text-xs text-ink/55">Contoh fiktif · Bukan penawaran produk</p></div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="explore-container py-12 sm:py-16" aria-labelledby="closing-title">
        <div class="flex flex-col items-start justify-between gap-7 rounded-3xl bg-primary p-8 text-white sm:p-12 md:flex-row md:items-center"><div><p class="eyebrow text-secondary">Mulai dari rasa ingin tahu</p><h2 id="closing-title" class="mt-4 max-w-xl text-2xl font-medium leading-snug sm:text-3xl">Kenali tempatnya.<br>Temukan ceritanya. Dukung karya lokalnya.</h2></div><a href="#wisata" class="shrink-0 rounded-full bg-secondary px-6 py-3.5 text-sm font-semibold text-ink transition-colors hover:bg-white">Lihat inspirasi <span class="ml-5" aria-hidden="true">↗</span></a></div>
    </section>
@endsection
