@props(['review'])

<article class="es-partner-card es-partner-review">
    <header>
        <div><h3>{{ $review->displayLabel() }}</h3><small>{{ $review->created_at->format('d/m/Y') }}</small></div>
        <span class="es-partner-review__stars" aria-label="{{ $review->rating }} dari 5 bintang"><span aria-hidden="true">{{ str_repeat('★', $review->rating) }}</span></span>
    </header>
    @if(filled($review->body))<p class="es-review-text">{{ $review->body }}</p>@endif
</article>
