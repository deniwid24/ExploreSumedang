@props(['card' => null, 'culinary' => false])

@php
    $label = $culinary ? 'Kuliner' : 'Wisata';
    $catalogUrl = $culinary ? route('kategori.index', ['q' => 'kuliner']) : route('wisata.index');
    $rating = $card['rating'] ?? null;
    $ratingLabel = is_numeric($rating) && $rating >= 1 && $rating <= 5 ? number_format((float) $rating, 1) : null;
@endphp

<article @class(['es-bino-suggestion', 'es-bino-suggestion--culinary' => $culinary])>
    <div class="es-bino-suggestion__media">
        @if($card['image'] ?? null)
            <img src="{{ $card['image']['url'] }}" alt="{{ $card['image']['alt'] }}" loading="lazy">
        @else
            <x-explore.catalog-placeholder :category="$culinary ? 'kuliner' : 'wisata'" />
        @endif
        <span class="es-bino-suggestion__category">{{ $card['category'] ?? $label }}</span>
        @if(($card['location'] ?? null) || $ratingLabel)
            <div class="es-bino-suggestion__meta">
                @if($card['location'] ?? null)
                    <span class="es-bino-suggestion__location">{{ $card['location'] }}</span>
                @endif
                @if($ratingLabel)
                    <span class="es-bino-suggestion__rating">
                        <img src="{{ asset('images/bino-v2/rating-star.svg') }}" alt="">
                        <span><span class="sr-only">Rating </span>{{ $ratingLabel }}<span class="sr-only"> dari 5</span></span>
                        @if($card['reviewCount'] ?? null)<small>({{ $card['reviewCount'] }} ulasan)</small>@endif
                    </span>
                @endif
            </div>
        @endif
    </div>
    <div class="es-bino-suggestion__body">
        <div class="es-bino-suggestion__description">
            <h3>
                @if($card && $culinary)
                    <a href="{{ $card['detailUrl'] }}">{{ $card['title'] }}</a>
                @else
                    {{ $card['title'] ?? ($culinary ? 'Jelajahi kategori' : 'Jelajahi wisata') }}
                @endif
            </h3>
            @if($card['summary'] ?? null)
                <p>{{ $card['summary'] }}</p>
            @endif
            @if($card && !$ratingLabel)
                <small>Rating belum tersedia</small>
            @endif
        </div>
        <div class="es-bino-suggestion__actions">
            @if($card)
                <div class="es-bino-suggestion__price">
                    <small>{{ $culinary ? 'Harga' : 'Tiket masuk' }}</small>
                    <span>
                        <strong>{{ $card['price'] ?? 'Belum tersedia' }}</strong>
                        @if(($card['price'] ?? null) && ($card['priceUnit'] ?? null))
                            <small>/ {{ $card['priceUnit'] }}</small>
                        @endif
                    </span>
                </div>
                @unless($culinary)
                    <a class="es-button" href="{{ $card['detailUrl'] }}">
                        Lihat Detail <img src="{{ asset('images/bino-v2/detail.svg') }}" alt="">
                    </a>
                @endunless
            @else
                <a class="es-button" href="{{ $catalogUrl }}">Buka katalog {{ strtolower($label) }}</a>
            @endif
            @if($culinary && ($card['hasMenu'] ?? false))
                <a class="es-button" href="{{ $card['detailUrl'] }}#detail-items">
                    Lihat Menu <img src="{{ asset('images/bino-v2/menu.svg') }}" alt="">
                </a>
            @elseif($culinary)
                <button class="es-button" type="button" disabled aria-label="Lihat Menu, belum tersedia">
                    Lihat Menu <img src="{{ asset('images/bino-v2/menu.svg') }}" alt="">
                </button>
                <small class="es-bino-suggestion__menu-status">Menu belum tersedia.</small>
            @endif
        </div>
    </div>
</article>
