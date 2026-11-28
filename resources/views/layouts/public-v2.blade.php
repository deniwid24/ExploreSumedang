@inject('partnerRegistration', 'App\Http\PartnerRegistration')

@php
    $publicLinks = [
        ['label' => 'Beranda', 'href' => route('home'), 'current' => request()->routeIs('home')],
        ['label' => 'Kategori', 'href' => route('kategori.index'), 'current' => request()->routeIs('kategori.index')],
        ['label' => 'Bino AI', 'href' => route('bino-ai.index'), 'current' => request()->routeIs('bino-ai.index')],
        ['label' => 'Tentang Kami', 'href' => route('about.index'), 'current' => request()->routeIs('about.index')],
    ];
    $catalogLinks = [
        ['label' => 'Wisata', 'href' => route('wisata.index'), 'current' => request()->routeIs('wisata.index')],
    ];
    foreach (['kuliner' => 'Kuliner', 'oleh-oleh' => 'Oleh-Oleh', 'kerajinan' => 'Kerajinan'] as $slug => $label) {
        $catalogLinks[] = [
            'label' => $label,
            'href' => route('umkm.index', ['category' => $slug]),
            'current' => request()->routeIs('umkm.index') && request()->query('category') === $slug,
        ];
    }
    if (isset($catalogCategories)) {
        $catalogLinks = [];
        foreach ($catalogCategories as $category) {
            if ($category['href'] !== null) {
                $catalogLinks[] = $category + ['current' => ($catalogKey ?? null) === $category['key']];
            }
        }
    }
    $registrationAvailable ??= auth('web')->guest() && $partnerRegistration->isAvailable();
@endphp

<x-explore.v2-shell :title="$pageTitle ?? trim($__env->yieldContent('title', 'Beranda'))" theme="public">
    <header class="es-public-header">
        <div class="es-container es-public-header__bar">
            <div class="es-public-header__brand">
                @hasSection('back-url')
                    <a class="es-button es-button--secondary es-button--icon" href="{{ trim($__env->yieldContent('back-url')) }}" aria-label="{{ trim($__env->yieldContent('back-label', 'Kembali')) }}">
                        <span aria-hidden="true">←</span>
                    </a>
                @endif
                <x-explore.brand />
            </div>
            <div class="es-public-header__dock" data-es-drawer-dock>
                <div class="es-public-header__menu" data-es-drawer-content>
                    <nav class="es-public-header__navigation" aria-label="Navigasi utama">
                        <x-explore.nav-links :items="$publicLinks" />
                        <details class="es-submenu">
                            <summary>Jelajahi</summary>
                            <x-explore.nav-links :items="$catalogLinks" />
                        </details>
                    </nav>
                    <nav class="es-public-header__account" aria-label="Navigasi akun">
                        @auth('web')
                            <a class="es-button es-button--secondary" href="{{ route('dashboard') }}">Akun saya</a>
                            <x-explore.logout />
                        @else
                            <a class="es-button es-button--secondary" href="{{ route('login') }}">Masuk Akun</a>
                            @if($registrationAvailable)
                                <a class="es-button es-button--primary" href="{{ route('partner-applications.create') }}">Daftar Mitra</a>
                            @endif
                        @endauth
                    </nav>
                </div>
            </div>
            <x-explore.drawer-trigger id="es-main-drawer" />
        </div>
    </header>

    <x-explore.drawer id="es-main-drawer" />
    <main id="konten" class="es-public-main" tabindex="-1">@yield('content')</main>

    <footer class="es-public-footer" id="tentang">
        <div class="es-container es-public-footer__content">
            <div>
                <a href="{{ route('home') }}">ExploreSumedang</a>
                <p>Informasi wisata dan promosi usaha lokal Sumedang. Proyek independen kelompok mahasiswa.</p>
            </div>
            <a href="{{ route('about.index') }}">Tentang Kami</a>
        </div>
    </footer>
</x-explore.v2-shell>
