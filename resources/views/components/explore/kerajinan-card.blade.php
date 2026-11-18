@props(['card'])

<article class="craft-catalog-card" @isset($card['preview']) data-craft-preview="{{ $card['preview'] }}" @endisset>
    <div class="craft-card-photo">
        @isset($card['image'])
            <img src="{{ $card['image'] }}" alt="{{ $card['imageAlt'] ?? '' }}" width="512" height="279" loading="lazy">
        @else
            <span class="sr-only">Foto belum tersedia</span>
        @endisset
        @isset($card['highlight'])
            <span @class(['craft-card-highlight', 'craft-card-heritage' => $card['highlightIcon'] === 'heritage'])><i class="craft-icon craft-icon-{{ $card['highlightIcon'] }}" aria-hidden="true"></i>{{ $card['highlight'] }}</span>
        @endisset
        <span class="craft-card-badge">{{ $card['badge'] }}</span>
        @isset($card['rating'])
            <span class="craft-card-rating"><i class="craft-icon craft-icon-rating" aria-hidden="true"></i><strong>{{ $card['rating'] }}</strong> ({{ $card['reviews'] }})</span>
        @endisset
    </div>

    <div class="craft-card-body">
        <div class="craft-card-heading">
            <div>
                <h2>{{ $card['name'] }}</h2>
                <p class="craft-card-location"><i class="craft-icon craft-icon-pin" aria-hidden="true"></i>{{ $card['location'] }}</p>
            </div>
            @isset($card['price'])
                <p class="craft-card-price">Rentang Harga<strong>{{ $card['price'] }}</strong></p>
            @endisset
        </div>
        @isset($card['tags'])
            <ul class="craft-card-tags" aria-label="Motif contoh">
                @foreach($card['tags'] as $tag)<li>{{ $tag }}</li>@endforeach
            </ul>
        @endisset
        <p class="craft-card-description">{{ $card['description'] }}</p>
        <div class="craft-card-footer">
            @isset($card['feature'])
                <span class="craft-card-feature craft-feature-{{ $card['featureIcon'] }}"><i class="craft-icon craft-icon-{{ $card['featureIcon'] }}" aria-hidden="true"></i>{{ $card['feature'] }}</span>
            @endisset
            @isset($card['href'])
                <a class="craft-card-action" href="{{ $card['href'] }}" aria-label="Lihat detail {{ $card['name'] }}">{{ $card['action'] }}<i class="craft-icon craft-icon-arrow-green" aria-hidden="true"></i></a>
            @else
                <button @class(['craft-card-action', 'craft-card-action-primary' => $card['preview'] === 'anyaman-cikeruh']) type="button" disabled>{{ $card['action'] }}<i class="craft-icon craft-icon-{{ $card['preview'] === 'anyaman-cikeruh' ? 'arrow-white' : 'arrow-green' }}" aria-hidden="true"></i></button>
            @endisset
        </div>
    </div>
</article>
