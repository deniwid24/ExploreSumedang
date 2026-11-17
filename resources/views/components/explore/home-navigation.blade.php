<nav {{ $attributes->class('home-navigation') }} aria-label="Navigasi Beranda">
    <a href="{{ route('home') }}" aria-current="page"><span><i class="home-icon home-icon-nav-home" aria-hidden="true"></i></span>Beranda</a>
    <a href="#kategori"><span><i class="home-icon home-icon-nav-category" aria-hidden="true"></i></span>Kategori</a>
    <button type="button" disabled><span><i class="home-icon home-icon-nav-ai" aria-hidden="true"></i></span>Bino AI</button>
    <a href="#tentang"><span><i class="home-icon home-icon-nav-about" aria-hidden="true"></i></span>Tentang</a>
</nav>
