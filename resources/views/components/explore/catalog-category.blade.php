@props(['category', 'current' => false])

@if($category['href'])
    <a href="{{ $category['href'] }}" @if($current) aria-current="page" @endif>
        <span class="es-catalog-switch__icon"><span class="es-catalog-icon es-catalog-icon--{{ $category['key'] }}" aria-hidden="true"></span></span>
        <span>{{ $category['label'] }}</span>
        @if($category['publishedCount'] !== null)
            <small>{{ $category['publishedCount'] }} {{ $category['key'] === 'wisata' ? 'destinasi' : 'usaha' }}</small>
        @endif
    </a>
@else
    <span class="es-catalog-switch__unavailable" @if($current) aria-current="page" @endif>
        <span class="es-catalog-switch__icon"><span class="es-catalog-icon es-catalog-icon--{{ $category['key'] }}" aria-hidden="true"></span></span>
        <span>{{ $category['label'] }}</span>
        <small>Belum tersedia</small>
    </span>
@endif
