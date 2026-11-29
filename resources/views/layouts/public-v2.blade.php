@inject('partnerRegistration', 'App\Http\PartnerRegistration')

@php
    $publicLinks = [
        ['label' => 'Beranda', 'href' => route('home'), 'current' => request()->routeIs('home'), 'icon' => 'home'],
        ['label' => 'Kategori', 'href' => route('kategori.index'), 'current' => request()->routeIs('kategori.index'), 'icon' => 'category'],
        ['label' => 'Bino AI', 'href' => route('bino-ai.index'), 'current' => request()->routeIs('bino-ai.index'), 'icon' => 'bino'],
        ['label' => 'Tentang Kami & Layanan', 'href' => route('about.index'), 'current' => request()->routeIs('about.index'), 'icon' => 'about'],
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
    $isHome = request()->routeIs('home');
    $catalogHeader = trim($__env->yieldContent('catalog-header'));
    $catalogDirectory = $catalogHeader === 'directory';
    $catalogListing = $catalogHeader !== '' && !$catalogDirectory;
    $registrationMessage = auth('web')->check() && $partnerRegistration->isAvailable()
        ? 'Keluar dari akun untuk mengajukan pendaftaran mitra.'
        : 'Pendaftaran mitra belum dibuka.';
    $hasBackLink = trim($__env->yieldContent('back-url')) !== '';
    $referenceHeader = $hasBackLink || request()->routeIs('kategori.index', 'bino-ai.index', 'about.index');
@endphp

<x-explore.v2-shell :title="$pageTitle ?? trim($__env->yieldContent('title', 'Beranda'))" theme="public" :home="$isHome" :local-fonts="$catalogHeader !== ''">
    <header @class([
        'es-public-header',
        'es-public-header--home' => $isHome,
        'es-public-header--reference' => $referenceHeader && $catalogHeader === '',
        'es-public-header--back' => $hasBackLink && !$catalogListing,
        'es-public-header--catalog-directory' => $catalogDirectory,
        'es-public-header--catalog-listing' => $catalogListing,
        'es-public-header--catalog-craft' => $catalogHeader === 'kerajinan',
    ])>
        <div class="es-container es-public-header__bar">
            @if($hasBackLink)
                <a class="es-button es-button--secondary es-button--icon es-public-header__back" href="{{ trim($__env->yieldContent('back-url')) }}" aria-label="{{ trim($__env->yieldContent('back-label', 'Kembali')) }}">
                    @if($catalogListing)
                        <img src="{{ asset('images/kategori/'.($catalogHeader === 'kerajinan' ? 'back-kerajinan.svg' : 'back.svg')) }}" alt="">
                    @else
                        <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m15 5-7 7 7 7"/>
                        </svg>
                    @endif
                </a>
                @unless($catalogListing)<x-explore.drawer-trigger id="es-main-drawer" />@endunless
            @endif
            <div class="es-public-header__brand"><x-explore.brand :original="$isHome || $catalogHeader !== ''" /></div>
            <div class="es-public-header__dock" data-es-drawer-dock>
                <div class="es-public-header__menu" data-es-drawer-content>
                    <nav class="es-public-header__navigation" aria-label="Navigasi utama">
                        <x-explore.nav-links :items="$publicLinks" original-icons>
                            <li>
                                <x-explore.partner-registration-link :available="$registrationAvailable" status-id="nav-partner-status"
                                    :message="$registrationMessage" original />
                            </li>
                        </x-explore.nav-links>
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
                            <a class="es-button es-button--secondary es-public-login" href="{{ route('login') }}">
                                <x-explore.figma-icon name="login" original /> Masuk Akun
                            </a>
                        @endauth
                    </nav>
                </div>
            </div>
            @unless($hasBackLink)
                <x-explore.drawer-trigger id="es-main-drawer" :original="$isHome || $catalogDirectory" />
            @endunless
        </div>
    </header>

    <x-explore.drawer id="es-main-drawer" public :catalog-directory="$catalogDirectory" />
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
