@props(['destination' => null, 'sample' => null])

@php
    $cover = $destination?->images->first(fn ($image) => $image->public_url !== null);
    $name = $sample['name'] ?? $destination->name;
    $photo = $sample
        ? 'data:image/webp;base64,'.base64_encode(file_get_contents(resource_path('images/wisata-catalog/preview/'.$sample['image'].'.webp')))
        : $cover?->public_url;
    $url = $destination ? route('wisata.show', $destination->slug) : null;
    $price = $sample['price'] ?? match (true) {
        $destination?->ticket_price === null => null,
        (float) $destination->ticket_price === 0.0 => 'Gratis',
        default => 'Rp '.number_format((float) $destination->ticket_price, str_ends_with($destination->ticket_price, '.00') ? 0 : 2, ',', '.'),
    };
@endphp

<article class="wisata-card">
    <div class="wisata-card-photo">
        @if($photo)
            <img src="{{ $photo }}" width="640" height="360" alt="{{ $cover?->alt_text ?: $name }}" loading="lazy">
        @else
            <x-explore.landscape class="wisata-card-placeholder" />
            <span class="wisata-placeholder-label">Ilustrasi pengganti</span>
        @endif

        @if($sample)
            <span class="wisata-card-badge wisata-tone-{{ $sample['icon'] }}"><x-explore.wisata-icon :name="$sample['icon']" />{{ $sample['badge'] }}</span>
            <span class="wisata-card-rating"><x-explore.wisata-icon name="star" /> <strong>{{ $sample['rating'] }}</strong> <span>({{ $sample['reviews'] }}+ ulasan)</span></span>
        @elseif($destination->is_demo)
            <span class="wisata-card-badge">Data contoh</span>
        @endif
        <button type="button" class="wisata-bookmark" disabled aria-label="Simpan destinasi belum tersedia"><x-explore.wisata-icon name="bookmark" /></button>
        <span class="wisata-card-theme">{{ $sample['theme'] ?? $destination->category->name }}</span>
    </div>
    <div class="wisata-card-body">
        <div class="wisata-card-heading">
            <h3>{{ $name }}</h3>
            <div class="wisata-ticket">
                @if($price !== null)
                    <span>{{ $sample['ticket'] ?? 'Tiket Masuk' }}</span>
                    <strong>{{ $price }}</strong>
                @else
                    <span>Informasi tiket belum tersedia</span>
                @endif
            </div>
        </div>
        @if($sample || $destination->district)
            <p class="wisata-location"><x-explore.wisata-icon name="pin" />{{ $sample['location'] ?? $destination->district }}</p>
        @endif
        @unless($sample)
            <p class="wisata-location">{{ $destination->approved_rating === null ? 'Belum ada rating' : \App\Http\VisitorReviews::label((float) $destination->approved_rating).' ('.$destination->approved_reviews_count.' ulasan)' }}</p>
        @endunless
        <p class="wisata-description">{{ $sample['description'] ?? ($destination->summary ?: $destination->description) }}</p>
        <div class="wisata-card-footer">
            @if($sample)
                <ul class="wisata-tags">
                    @foreach($sample['tags'] as $tag)<li>{{ $tag }}</li>@endforeach
                </ul>
            @endif
            @if($url)
                <a class="wisata-action" href="{{ $url }}" aria-label="Jelajahi {{ $name }}">Jelajahi <x-explore.wisata-icon name="arrow" /></a>
            @else
                <button class="wisata-action" type="button" disabled aria-label="Detail contoh belum tersedia">Jelajahi <x-explore.wisata-icon name="arrow" /></button>
            @endif
        </div>
    </div>
</article>
