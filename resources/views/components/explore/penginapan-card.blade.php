@props(['destination' => null, 'sample' => null])

@php
    $cover = $destination?->images->first(fn ($image) => $image->public_url !== null);
    $name = $sample['name'] ?? $destination->name;
    $location = $sample['location'] ?? $destination->district;
    $photo = $sample
        ? 'data:image/webp;base64,'.base64_encode(file_get_contents(resource_path('images/penginapan-catalog/preview/'.$sample['image'].'.webp')))
        : $cover?->public_url;
@endphp

<article class="penginapan-card">
    <div class="penginapan-card-photo">
        @if($photo)
            <img src="{{ $photo }}" width="358" height="192" alt="{{ $cover?->alt_text ?: $name }}" loading="lazy">
        @else
            <x-explore.landscape class="penginapan-card-placeholder" />
            <span class="penginapan-photo-fallback">Ilustrasi pengganti</span>
        @endif
        @if($sample && $sample['badge'])
            <span class="penginapan-card-badge penginapan-tone-{{ $sample['icon'] }}"><x-explore.penginapan-icon :name="$sample['icon']" />{{ $sample['badge'] }}</span>
        @elseif($destination?->is_demo)
            <span class="penginapan-card-badge">Data contoh</span>
        @endif
        @if($sample)
            <span class="penginapan-rating"><x-explore.penginapan-icon name="star" /> <strong>{{ $sample['rating'] }}</strong> ({{ $sample['reviews'] }} ulasan)</span>
        @endif
        <button type="button" @class(['penginapan-favorite', 'penginapan-favorite-sample' => ($sample['icon'] ?? null) === 'popular']) disabled aria-label="Favorit belum tersedia"><x-explore.penginapan-icon name="heart" /></button>
    </div>
    <div class="penginapan-card-body">
        <h3>
            @if($destination)
                <a href="{{ route('wisata.show', $destination->slug) }}">{{ $name }}</a>
            @else
                {{ $name }}
            @endif
        </h3>
        @if($location)<p class="penginapan-location"><x-explore.penginapan-icon name="pin" />{{ $location }}</p>@endif
        @unless($sample)
            <p class="penginapan-location">{{ $destination->approved_rating === null ? 'Belum ada rating' : \App\Http\VisitorReviews::label((float) $destination->approved_rating).' ('.$destination->approved_reviews_count.' ulasan)' }}</p>
        @endunless
        @if($sample)
            <ul class="penginapan-tags">
                @foreach($sample['facilities'] as $facility)<li>{{ $facility }}</li>@endforeach
            </ul>
        @elseif($destination->summary || $destination->description)
            <p class="penginapan-summary">{{ $destination->summary ?: $destination->description }}</p>
        @endif

        <div class="penginapan-card-footer">
            <div class="penginapan-price">
                @if($sample)
                    <span>Mulai dari</span>
                    <p><strong>{{ $sample['price'] }}</strong> / {{ $sample['unit'] }}</p>
                @else
                    <span>Tarif belum tersedia</span>
                @endif
            </div>
            <button type="button" @class(['penginapan-action', 'penginapan-action-unit' => ($sample['unit'] ?? null) === 'unit']) disabled
                aria-label="{{ ($sample['unit'] ?? null) === 'unit' ? 'Sewa unit belum tersedia' : 'Lihat kamar belum tersedia' }}">
                {{ ($sample['unit'] ?? null) === 'unit' ? 'Sewa Unit' : 'Lihat Kamar' }}
            </button>
        </div>
    </div>
</article>
