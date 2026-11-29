@props(['category', 'current' => false, 'compact' => false])

@if($category['href'])
    <a href="{{ $category['href'] }}" @if($current) aria-current="page" @endif>
        <span class="es-catalog-switch__icon" aria-hidden="true">@unless($compact)<span class="es-catalog-icon es-catalog-icon--{{ $category['key'] }}"></span>@endunless</span>
        <span>{{ $category['label'] }}</span>
        @if($category['publishedCount'] !== null)
            <small @class(['sr-only' => $compact])>{{ $category['publishedCount'] }} {{ $category['key'] === 'wisata' ? 'destinasi' : 'usaha' }}</small>
        @endif
    </a>
@else
    <span class="es-catalog-switch__unavailable" @if($current) aria-current="page" @endif>
        <span class="es-catalog-switch__icon" aria-hidden="true">@unless($compact)<span class="es-catalog-icon es-catalog-icon--{{ $category['key'] }}"></span>@endunless</span>
        <span>{{ $category['label'] }}</span>
        <small @class(['sr-only' => $compact])>Belum tersedia</small>
    </span>
@endif
