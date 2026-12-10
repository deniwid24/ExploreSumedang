@props(['card', 'showContact' => false, 'showSummary' => false, 'homeLabels' => null, 'showMeta' => false, 'catalogVariant' => null, 'priceNote' => null])
@php
    $isCatalog = $catalogVariant !== null;
    $ratingLabel = \App\Http\VisitorReviews::label($card['rating'] ?? null);
    $ratingText = $ratingLabel === null ? 'Belum ada rating' : $ratingLabel.' ('.$card['reviewCount'].' ulasan)';
@endphp

<article class="es-card es-catalog-card" data-object-type="{{ $card['objectType'] }}" data-object-id="{{ $card['objectId'] }}">
    <a class="es-catalog-card__link" href="{{ $card['detailUrl'] }}" aria-labelledby="kartu-{{ $card['objectType'] }}-{{ $card['objectId'] }}">
        <div class="es-catalog-card__media">
            @if($card['image'])
                <img src="{{ $card['image']['url'] }}" alt="{{ $card['image']['alt'] }}" width="400" height="300" loading="lazy" decoding="async">
            @else
                @if($homeLabels !== null || $isCatalog)
                    <span class="sr-only">Foto belum tersedia</span>
                @else
                    <div class="es-catalog-card__placeholder">
                        <x-explore.landscape />
                        <span>Foto belum tersedia</span>
                    </div>
                @endif
            @endif
            <x-explore.status-badge tone="success" :class="'es-catalog-card__category es-catalog-card__category--'.$card['categoryKey']">{{ $homeLabels[$card['categoryKey']] ?? $card['category'] }}</x-explore.status-badge>
        </div>
        <div class="es-catalog-card__body">
            <h3 id="kartu-{{ $card['objectType'] }}-{{ $card['objectId'] }}">{{ $card['title'] }}</h3>
            @if($card['location'] || ($showContact && $card['address']))
                <p class="es-catalog-card__location">
                    @if($isCatalog)
                        <img class="es-catalog-card__pin" src="{{ asset('images/kategori/'.($catalogVariant === 'kuliner' ? 'pin-kuliner.svg' : 'pin.svg')) }}" alt="">
                    @elseif($homeLabels !== null)
                        <x-explore.figma-icon name="pin" original />
                    @else
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
                            <path d="M20 10c0 5-8 10-8 10S4 15 4 10a8 8 0 1 1 16 0Z" /><circle cx="12" cy="10" r="2.5" />
                        </svg>
                    @endif
                    {{ implode(', ', array_filter([$showContact ? $card['address'] : null, $card['location']])) }}
                </p>
            @endif
            @if(($showContact || $showSummary) && $card['summary'])
                <p class="es-catalog-card__summary">{{ $card['summary'] }}</p>
            @endif
            @if(!$showMeta && $card['price'])
                <p class="es-catalog-card__price"><span>Tiket masuk</span> {{ $card['price'] }}</p>
            @endif
            @if($card['badge'])
                <x-explore.status-badge tone="warning">{{ $card['badge'] }}</x-explore.status-badge>
            @endif
        </div>
        @if($showMeta)
            <div class="es-catalog-card__meta">
                @if($priceNote !== null)
                    <p class="es-catalog-card__price">{{ $priceNote }}</p>
                @elseif($card['price'])
                    <p class="es-catalog-card__price"><span>Tiket masuk</span> {{ $card['price'] }}</p>
                @endif
                @if($isCatalog)
                    <p class="es-catalog-card__rating">
                        @if($catalogVariant === 'directory')
                            <x-explore.figma-icon name="star" original />
                        @else
                            <img src="{{ asset('images/kategori/star.svg') }}" alt="">
                        @endif
                        {{ $ratingText }}
                    </p>
                @elseif($homeLabels !== null)
                    <p class="es-catalog-card__rating"><x-explore.figma-icon name="star" original /> {{ $ratingText }}</p>
                @elseif($ratingLabel !== null || !$card['price'])
                    <p>{{ $ratingText }}</p>
                @endif
            </div>
        @endif
    </a>

    @if($showContact && ($card['whatsappUrl'] || $card['mapsUrl']))
        <div class="es-catalog-card__actions">
            @if($card['whatsappUrl'])
                <a href="{{ $card['whatsappUrl'] }}" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp {{ $card['title'] }}">WhatsApp</a>
            @endif
            @if($card['mapsUrl'])
                <a href="{{ $card['mapsUrl'] }}" target="_blank" rel="noopener noreferrer" aria-label="Peta {{ $card['title'] }}">Peta</a>
            @endif
        </div>
    @endif
</article>
