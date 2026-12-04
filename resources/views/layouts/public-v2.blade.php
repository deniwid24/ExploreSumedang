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
    $detailHeader = $__env->hasSection('detail-header');
    $registrationMessage = auth('web')->check() && !$registrationAvailable && $partnerRegistration->isAvailable()
        ? 'Buka Akun saya untuk melihat tindakan kemitraan yang tersedia.'
        : 'Pendaftaran mitra belum dibuka.';
    $hasBackLink = trim($__env->yieldContent('back-url')) !== '';
    $isAbout = request()->routeIs('about.index');
    $informationHeader = $isAbout || request()->routeIs('bino-ai.index');
    $referenceHeader = $hasBackLink || $informationHeader || request()->routeIs('kategori.index');
@endphp

<x-explore.v2-shell :title="$pageTitle ?? trim($__env->yieldContent('title', 'Beranda'))" theme="public" :home="$isHome"
    :local-fonts="$catalogHeader !== '' || $detailHeader || $informationHeader || request()->routeIs('account', 'legal.*')">
    <header @class([
        'es-public-header',
        'es-public-header--home' => $isHome,
        'es-public-header--reference' => $referenceHeader && $catalogHeader === '' && !$detailHeader,
        'es-public-header--information' => $informationHeader,
        'es-public-header--back' => $hasBackLink && !$catalogListing && !$detailHeader,
        'es-public-header--detail' => $detailHeader,
        'es-public-header--catalog-directory' => $catalogDirectory,
        'es-public-header--catalog-listing' => $catalogListing,
        'es-public-header--catalog-craft' => $catalogHeader === 'kerajinan',
    ])>
        <div class="es-container es-public-header__bar">
            @if($hasBackLink)
                <a class="es-button es-button--secondary es-button--icon es-public-header__back" href="{{ trim($__env->yieldContent('back-url')) }}" aria-label="{{ trim($__env->yieldContent('back-label', 'Kembali')) }}">
                    @if($detailHeader)
                        <x-explore.figma-icon name="back" detail />
                    @elseif($catalogListing)
                        <img src="{{ asset('images/kategori/'.($catalogHeader === 'kerajinan' ? 'back-kerajinan.svg' : 'back.svg')) }}" alt="">
                    @else
                        <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m15 5-7 7 7 7"/>
                        </svg>
                    @endif
                </a>
            @endif
            <div class="es-public-header__brand"><x-explore.brand :original="$isHome || $catalogHeader !== '' || $detailHeader || $informationHeader" /></div>
            <div class="es-public-header__dock" data-es-drawer-dock>
                <div class="es-public-header__menu" data-es-drawer-content>
                    <nav class="es-public-header__navigation" aria-label="Navigasi utama">
                        <x-explore.nav-links :items="$publicLinks" original-icons mobile-icons>
                            <li>
                                <x-explore.partner-registration-link :available="$registrationAvailable" status-id="nav-partner-status"
                                    :message="$registrationMessage" original mobile-navigation />
                            </li>
                        </x-explore.nav-links>
                        <details class="es-submenu">
                            <summary>Jelajahi</summary>
                            <x-explore.nav-links :items="$catalogLinks" />
                        </details>
                    </nav>
                    <nav class="es-public-header__account" aria-label="Navigasi akun">
                        @auth('web')
                            <a class="es-button es-button--secondary" href="{{ route('account') }}" @if(request()->routeIs('account')) aria-current="page" @endif>Akun saya</a>
                            <x-explore.logout />
                        @else
                            <a class="es-button es-button--secondary es-public-login" href="{{ route('login') }}">
                                <x-explore.figma-icon name="login" original mobile-navigation />
                                <span class="es-public-login__header-label">Masuk Akun</span>
                                <span class="es-public-login__drawer-label">Masuk Akun Mitra</span>
                            </a>
                        @endauth
                    </nav>
                </div>
            </div>
            <x-explore.drawer-trigger id="es-main-drawer" :original="$isHome || $catalogDirectory || $informationHeader"
                :icon-src="$isAbout ? asset('images/about-v2/mobile-menu.svg') : null" />
        </div>
    </header>

    <x-explore.drawer id="es-main-drawer" public />
    @if($detailHeader)
        <a class="es-skip" href="#aksi-detail" data-es-detail-skip hidden>Lewati ke rute dan kontak</a>
        <div class="es-detail-scrollport" data-es-detail-scrollport role="region" aria-label="Konten detail">
    @endif
    <main id="konten" class="es-public-main" tabindex="-1">@yield('content')</main>

    @hasSection('public-footer')
        @yield('public-footer')
    @else
        <footer class="es-public-footer" id="tentang">
            <div class="es-container es-public-footer__content">
                <div>
                    <a href="{{ route('home') }}">ExploreSumedang</a>
                    <p>Informasi wisata dan promosi usaha lokal Sumedang. Proyek independen kelompok mahasiswa.</p>
                </div>
                <nav class="es-service-links" aria-label="Informasi ExploreSumedang">
                    <a href="{{ route('about.index') }}">Tentang Kami</a>
                    <a href="{{ route('legal.partner-terms') }}">Syarat dan Ketentuan Mitra</a>
                    <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a>
                </nav>
            </div>
        </footer>
    @endif
    @if($detailHeader)
        </div>
        <div class="es-detail-dock" data-es-detail-dock hidden></div>
    @endif
</x-explore.v2-shell>
