@props(['business' => null, 'sample' => null])

@php
    $name = $sample ? implode(' ', $sample['title']) : $business->name;
    $location = $sample['location'] ?? implode(', ', array_filter([$business?->address, $business?->district]));
    $cover = $business?->images->first(fn ($image) => $image->public_url !== null);
    $photo = $sample
        ? 'data:image/webp;base64,'.base64_encode(file_get_contents(resource_path('images/kuliner-catalog/preview/'.$sample['image'].'.webp')))
        : $cover?->public_url;
    $whatsapp = $business?->whatsapp_url;
    $detail = $business && strlen($business->slug) <= 180 && preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $business->slug)
        ? route('umkm.show', $business->slug)
        : null;
@endphp

<article @class(['kuliner-card', 'kuliner-card-preview' => $sample !== null, 'kuliner-card-'.($sample['image'] ?? '') => $sample !== null])>
    <div class="kuliner-photo">
        @if($photo)
            <img src="{{ $photo }}" width="358" height="201" alt="{{ $cover?->alt_text ?: $name }}" loading="lazy">
        @else
            <x-explore.landscape class="kuliner-photo-placeholder" />
            <span class="kuliner-photo-label">Ilustrasi pengganti</span>
        @endif
        @if($sample)
            <span class="kuliner-card-badge">{{ $sample['badge'] }}</span>
            <span class="kuliner-rating"><x-explore.kuliner-icon name="star" /><strong>{{ $sample['rating'] }}</strong><span>({{ $sample['reviews'] }} ulasan)</span></span>
        @elseif($business->is_demo)
            <span class="kuliner-card-badge">Data contoh</span>
        @endif
        <button class="kuliner-bookmark" type="button" disabled aria-label="Simpan ke favorit belum tersedia"><x-explore.kuliner-icon name="bookmark" /></button>
    </div>

    <div class="kuliner-card-body">
        <div class="kuliner-card-heading">
            <h2>@if($sample){{ $sample['title'][0] }} <span>{{ $sample['title'][1] }}</span>@else{{ $name }}@endif</h2>
            <span class="kuliner-price">{{ $sample['price'] ?? 'Harga belum tersedia' }}</span>
        </div>
        @if($location)
            <p class="kuliner-location"><x-explore.kuliner-icon name="pin" /><span>{{ $location }}</span></p>
        @endif
        <p class="kuliner-description">{{ $sample['description'] ?? ($business->summary ?: $business->description) }}</p>
        @if($sample)
            <ul class="kuliner-tags" aria-label="Ciri khas kuliner">
                @foreach($sample['tags'] as $tag)
                    <li>{{ $tag }}</li>
                @endforeach
            </ul>
        @endif

        <div class="kuliner-card-actions">
            @if($whatsapp)
                <a href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer" aria-label="Hubungi WA — {{ $name }}"><x-explore.kuliner-icon name="message" />Hubungi WA</a>
            @else
                <button type="button" disabled aria-label="Hubungi WA belum tersedia"><x-explore.kuliner-icon name="message" />Hubungi WA</button>
            @endif
            @if($detail)
                <a href="{{ $detail }}" aria-label="Detail Kuliner — {{ $name }}">Detail Kuliner<x-explore.kuliner-icon name="arrow" /></a>
            @else
                <button type="button" disabled aria-label="{{ $sample ? 'Detail Menu' : 'Detail Kuliner' }} belum tersedia">{{ $sample ? 'Detail Menu' : 'Detail Kuliner' }}<x-explore.kuliner-icon name="arrow" /></button>
            @endif
        </div>
    </div>
</article>
