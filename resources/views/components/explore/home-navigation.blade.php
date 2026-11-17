@props(['active' => 'home'])

<nav {{ $attributes->class('home-navigation') }} aria-label="{{ $active === 'kategori' ? 'Navigasi Kategori' : 'Navigasi Beranda' }}">
    <a href="{{ route('home') }}" @if($active === 'home') aria-current="page" @endif><span><i class="home-icon home-icon-nav-home" aria-hidden="true"></i></span>Beranda</a>
    <a href="{{ route('kategori.index') }}" @if($active === 'kategori') aria-current="page" @endif><span><i class="home-icon home-icon-nav-category" aria-hidden="true"></i></span>Kategori</a>
    <button type="button" disabled><span><i class="home-icon home-icon-nav-ai" aria-hidden="true"></i></span>Bino AI</button>
    <a href="{{ $active === 'kategori' ? route('home').'#tentang' : '#tentang' }}"><span><i class="home-icon home-icon-nav-about" aria-hidden="true"></i></span>Tentang</a>
</nav>
