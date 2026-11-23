<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="ExploreSumedang — jelajahi katalog wisata dan inspirasi perjalanan Kabupaten Sumedang.">
    <meta name="theme-color" content="#246B4A">
    <title>@yield('title', 'Beranda') | {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite('resources/css/explore.css')
    @stack('page-styles')
</head>
<body>
    <a href="#konten" class="sr-only z-50 rounded bg-primary p-4 text-white focus:not-sr-only focus:fixed focus:left-4 focus:top-4">Lewati ke konten</a>
    @section('public-header')
    <header class="border-b border-primary/10 bg-background">
        <div class="explore-container flex min-h-24 flex-wrap items-center justify-between gap-4 py-5">
            <a href="{{ route('home') }}" aria-label="ExploreSumedang — Beranda" class="flex items-center gap-2.5">
                <span class="flex size-10 items-center justify-center rounded-xl bg-primary text-white" aria-hidden="true"><svg viewBox="0 0 32 32" class="size-7" fill="none"><path d="m3 24 10-16 7 10 4-6 6 12H3Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><circle cx="24" cy="6" r="3" fill="#D9A441"/></svg></span>
                <span class="font-heading text-lg font-bold tracking-tight sm:text-xl">Explore<span class="text-primary">Sumedang</span><span class="text-accent">.</span></span>
            </a>
            <nav aria-label="Navigasi utama" class="flex w-full flex-wrap items-center gap-x-6 gap-y-3 text-sm font-medium sm:w-auto sm:gap-8 lg:hidden">
                <a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif @class(['transition-colors hover:text-primary', 'text-primary underline decoration-secondary decoration-2 underline-offset-8' => request()->routeIs('home')])>Beranda</a>
                <a href="{{ route('wisata.index') }}" @if(request()->routeIs('wisata.*')) aria-current="page" @endif @class(['transition-colors hover:text-primary', 'text-primary underline decoration-secondary decoration-2 underline-offset-8' => request()->routeIs('wisata.*')])>Wisata</a>
                <a href="{{ route('umkm.index') }}" class="transition-colors hover:text-primary" @if(request()->routeIs('umkm.*')) aria-current="page" @endif>UMKM</a>
                <a href="{{ route('about.index') }}" class="transition-colors hover:text-primary">Tentang</a>
            </nav>
            <x-explore.desktop-navigation />
            <nav aria-label="Navigasi akun" class="flex flex-wrap items-center gap-4 text-sm font-semibold">
                @auth('web')
                    <a href="{{ route('dashboard') }}" class="text-primary hover:underline">Akun saya</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-full border border-primary/25 px-4 py-2 text-primary hover:bg-primary/10">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="text-primary hover:underline" @if(request()->routeIs('login')) aria-current="page" @endif>Masuk</a>
                    <a href="{{ route('register') }}" class="rounded-full bg-primary px-4 py-2 text-white hover:bg-ink" @if(request()->routeIs('register')) aria-current="page" @endif>Daftar</a>
                @endauth
            </nav>
        </div>
    </header>
    @show
    <main id="konten" tabindex="-1">@yield('content')</main>
    @section('public-footer')
    <footer id="tentang" class="bg-ink py-14 text-white">
        <div class="explore-container">
            <div class="grid gap-10 md:grid-cols-[2fr_1fr_1fr] md:gap-16">
                <div><a href="{{ route('home') }}" class="font-heading text-2xl font-semibold">ExploreSumedang<span class="text-secondary">.</span></a><p class="mt-4 max-w-sm text-sm leading-7 text-white/75">Ruang untuk mengenal pesona alam, cerita, dan karya lokal Kabupaten Sumedang.</p></div>
                <div><h2 class="text-sm font-semibold">Jelajahi</h2><div class="mt-4 flex flex-col items-start gap-3 text-sm text-white/75"><a class="hover:text-secondary" href="{{ route('wisata.index') }}">Inspirasi wisata</a><a class="hover:text-secondary" href="{{ route('umkm.index') }}">Karya UMKM</a><a class="hover:text-secondary" href="#konten">Kembali ke atas ↑</a></div></div>
                <div><h2 class="text-sm font-semibold">Tentang proyek</h2><p class="mt-4 text-sm leading-7 text-white/75">Proyek UAS ExploreSumedang.<br>Konten berlabel data contoh dan ilustrasi digunakan untuk demonstrasi.</p></div>
            </div>
            <div class="mt-12 flex flex-col justify-between gap-3 border-t border-white/15 pt-6 text-xs text-white/60 sm:flex-row"><p>© {{ date('Y') }} ExploreSumedang. Dibuat untuk belajar dan menjelajah.</p><span>Sumedang, Jawa Barat · Indonesia</span></div>
        </div>
    </footer>
    @show
</body>
</html>
