@props(['active' => 'home'])

@php
    $navigationLabel = match ($active) {
        'kategori' => 'Navigasi Kategori',
        'bino-ai' => 'Navigasi Bino AI',
        'kerajinan' => 'Navigasi Kerajinan',
        default => 'Navigasi Beranda',
    };
@endphp

<nav {{ $attributes->class('home-navigation') }} aria-label="{{ $navigationLabel }}">
    <a href="{{ route('home') }}" @if($active === 'home') aria-current="page" @endif><span><i class="home-icon home-icon-nav-home" aria-hidden="true"></i></span>Beranda</a>
    <a href="{{ route('kategori.index') }}" @if($active === 'kategori') aria-current="page" @endif><span><i class="home-icon home-icon-nav-category" aria-hidden="true"></i></span>Kategori</a>
    <a href="{{ route('bino-ai.index') }}" @if($active === 'bino-ai') aria-current="page" @endif><span><i class="home-icon home-icon-nav-ai" aria-hidden="true"></i></span>Bino AI</a>
    <a href="{{ $active === 'home' ? '#tentang' : route('home').'#tentang' }}"><span><i class="home-icon home-icon-nav-about" aria-hidden="true"></i></span>Tentang</a>
</nav>
