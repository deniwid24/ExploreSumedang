@props(['category' => null])

@php
    $icon = match ($category) {
        'wisata', 'wisata-alam', 'rekreasi', 'penginapan' => 'nature',
        'kuliner' => 'food',
        'kerajinan' => 'craft',
        'oleh-oleh' => 'souvenir',
        default => 'image',
    };
@endphp

<div {{ $attributes->class('es-catalog-placeholder') }} data-catalog-icon="{{ $icon }}">
    <img src="{{ asset('images/bino-v2/'.$icon.'.svg') }}" width="40" height="40" alt="">
    <span>Foto belum tersedia</span>
</div>
