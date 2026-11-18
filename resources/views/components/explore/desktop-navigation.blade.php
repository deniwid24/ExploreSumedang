@props(['compact' => false])

@php
    $items = [
        ['label' => 'Beranda', 'href' => route('home'), 'active' => request()->routeIs('home')],
        ['label' => 'Kategori', 'href' => route('kategori.index'), 'active' => request()->routeIs('kategori.index')],
        ['label' => 'Wisata', 'href' => route('wisata.index'), 'active' => request()->routeIs('wisata.*')],
        ['label' => 'UMKM', 'href' => route('umkm.index'), 'active' => request()->routeIs('umkm.*')],
        ['label' => 'Bino AI', 'href' => route('bino-ai.index'), 'active' => request()->routeIs('bino-ai.index')],
        ['label' => 'Tentang', 'href' => route('home').'#tentang', 'active' => false],
    ];
@endphp

<nav {{ $attributes->class([
    'hidden items-center whitespace-nowrap font-semibold text-ink lg:flex',
    'gap-4 text-sm xl:gap-8' => ! $compact,
    'gap-2 text-xs xl:gap-4 xl:text-sm' => $compact,
]) }} aria-label="Navigasi desktop" data-desktop-navigation>
    @foreach($items as $item)
        <a href="{{ $item['href'] }}" @if($item['active']) aria-current="page" @endif
            class="decoration-secondary decoration-2 underline-offset-8 [&[aria-current]]:underline">{{ $item['label'] }}</a>
    @endforeach
</nav>

@if(request()->routeIs('home'))
    <script>
        (() => {
            const navigation = document.currentScript.previousElementSibling;
            const home = navigation.querySelector('a:first-child');
            const about = navigation.querySelector('a:last-child');

            function updateCurrentLink() {
                if (window.location.hash === '#tentang') {
                    home.removeAttribute('aria-current');
                    about.setAttribute('aria-current', 'location');
                } else {
                    about.removeAttribute('aria-current');
                    home.setAttribute('aria-current', 'page');
                }
            }

            updateCurrentLink();
            window.addEventListener('hashchange', updateCurrentLink);
        })();
    </script>
@endif
