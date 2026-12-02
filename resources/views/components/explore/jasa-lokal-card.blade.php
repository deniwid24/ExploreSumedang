@props(['business' => null, 'sample' => null])

@php
    $name = $sample['name'] ?? $business->name;
    $location = $sample['location'] ?? implode(', ', array_filter([$business?->address, $business?->district]));
    $cover = $business?->images->first(fn ($image) => $image->public_url !== null);
    $photo = $sample
        ? 'data:image/webp;base64,'.base64_encode(file_get_contents(resource_path('images/jasa-lokal-catalog/preview/'.$sample['image'].'.webp')))
        : $cover?->public_url;
    $whatsapp = $business?->whatsapp_url;
    $detail = $business && strlen($business->slug) <= 180 && preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $business->slug)
        ? route('umkm.show', $business->slug)
        : null;
@endphp

<article @class(['jasa-lokal-card', 'jasa-lokal-card-'.($sample['image'] ?? '') => $sample !== null])>
    <div @class(['jasa-lokal-photo', 'jasa-lokal-photo-preview' => $sample !== null])>
        @if($photo)
            <img src="{{ $photo }}" width="358" height="176" alt="{{ $cover?->alt_text ?: $name }}" loading="lazy">
        @else
            <x-explore.landscape class="jasa-lokal-photo-placeholder" />
            <span class="jasa-lokal-photo-label">Ilustrasi pengganti</span>
        @endif
        @if($sample)
            <span class="jasa-lokal-card-badge">
                <x-explore.jasa-lokal-icon :name="$sample['icon']" />{{ $sample['badge'] }}
            </span>
            <span class="jasa-lokal-rating">
                <x-explore.jasa-lokal-icon name="star" /><strong>{{ $sample['rating'] }}</strong><span>({{ $sample['reviews'] }} ulasan)</span>
            </span>
        @elseif($business->is_demo)
            <span class="jasa-lokal-card-badge">Data contoh</span>
        @endif
    </div>

    <div class="jasa-lokal-card-body">
        <div class="jasa-lokal-card-heading">
            <div class="jasa-lokal-card-info">
                <h3>{{ $name }}</h3>
                @if($location)
                    <p class="jasa-lokal-location"><x-explore.jasa-lokal-icon name="pin" /><span>{{ $location }}</span></p>
                @endif
                @unless($sample)
                    <p class="jasa-lokal-location">{{ $business->approved_rating === null ? 'Belum ada rating' : \App\Http\VisitorReviews::label((float) $business->approved_rating).' ('.$business->approved_reviews_count.' ulasan)' }}</p>
                @endunless
            </div>
            <p class="jasa-lokal-tariff">
                @if($sample)
                    <span>Mulai dari</span>
                    <strong>{{ $sample['price'] }}</strong>
                    <span>/ {{ $sample['unit'] }}</span>
                @else
                    <span>Tarif belum tersedia</span>
                @endif
            </p>
        </div>
        <p class="jasa-lokal-description">{{ $sample['description'] ?? ($business->summary ?: $business->description) }}</p>

        <div class="jasa-lokal-card-actions">
            @if($whatsapp)
                <a href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer" aria-label="Hubungi WA — {{ $name }}"><x-explore.jasa-lokal-icon name="message" />Hubungi WA</a>
            @else
                <button type="button" disabled aria-label="Hubungi WA belum tersedia"><x-explore.jasa-lokal-icon name="message" />Hubungi WA</button>
            @endif
            @if($detail)
                <a href="{{ $detail }}" aria-label="Detail Layanan — {{ $name }}">Detail Layanan<x-explore.jasa-lokal-icon name="chevron" /></a>
            @else
                <button type="button" disabled aria-label="Detail Layanan belum tersedia">Detail Layanan<x-explore.jasa-lokal-icon name="chevron" /></button>
            @endif
        </div>
    </div>
</article>
