@props(['original' => false, 'catalogDrawer' => false])

<a href="{{ route('home') }}" {{ $attributes->class(['es-brand']) }}>
    @if($catalogDrawer)
        <img src="{{ asset('images/kategori/drawer-logo.png') }}" width="128" height="64" alt="ExploreSumedang · Beranda">
    @else
        <img src="{{ $original ? asset('images/home/logo.png') : Vite::asset('resources/images/about/logo.webp') }}"
            width="{{ $original ? 144 : 256 }}" height="{{ $original ? 72 : 128 }}" alt="ExploreSumedang · Beranda">
    @endif
</a>
