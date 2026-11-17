@props(['card'])

<article class="kategori-card">
    <a class="kategori-card-link" href="{{ $card['url'] }}">
        <div class="kategori-card-photo">
            <img src="{{ asset('images/kategori/'.$card['key'].'.webp') }}" alt="" width="144" height="108" loading="lazy">
            <span class="kategori-card-symbol"><i class="kategori-icon kategori-icon-{{ $card['icon'] }}" aria-hidden="true"></i></span>
        </div>
        <div class="kategori-card-heading">
            <h2>{{ $card['title'] }}</h2>
            <i class="kategori-icon kategori-icon-chevron" aria-hidden="true"></i>
        </div>
        <p class="kategori-card-description">{{ $card['description'] }}</p>
        <div class="kategori-card-meta">
            @if($card['publishedCount'] !== null)
                <span class="kategori-card-count">{{ number_format($card['publishedCount'], 0, ',', '.') }} {{ $card['countLabel'] }}</span>
            @else
                <span class="kategori-card-count" aria-hidden="true"></span>
            @endif
            <span class="kategori-card-dot" aria-hidden="true"></span>
        </div>
    </a>
</article>
