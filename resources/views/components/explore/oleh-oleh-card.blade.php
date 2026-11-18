@props(['business' => null, 'sample' => null])

@php
    $name = $sample['name'] ?? $business->name;
    $location = $sample['location'] ?? implode(', ', array_filter([$business?->address, $business?->district]));
    $cover = $business?->images->first(fn ($image) => $image->public_url !== null);
    $photo = $sample
        ? 'data:image/webp;base64,'.base64_encode(file_get_contents(resource_path('images/oleh-oleh-catalog/preview/'.$sample['image'].'.webp')))
        : $cover?->public_url;
    $actions = [
        ['label' => 'WhatsApp', 'icon' => 'message', 'url' => $business?->whatsapp_url],
        ['label' => 'Rute', 'icon' => 'route', 'url' => $business?->maps_url],
    ];
@endphp

<article class="oleh-oleh-card">
    <div class="oleh-oleh-card-photo">
        @if($photo)
            <img src="{{ $photo }}" width="358" height="176" alt="{{ $cover?->alt_text ?: $name }}" loading="lazy">
        @else
            <x-explore.landscape class="oleh-oleh-card-placeholder" />
            <span class="oleh-oleh-photo-fallback">Ilustrasi pengganti</span>
        @endif
        @if($sample && $sample['badge'])
            <span class="oleh-oleh-card-badge oleh-oleh-tone-{{ $sample['image'] }}">{{ $sample['badge'] }}</span>
        @elseif($business?->is_demo)
            <span class="oleh-oleh-card-badge">Data contoh</span>
        @endif
        @if($location)<span class="oleh-oleh-location"><x-explore.oleh-oleh-icon name="pin" /><span>{{ $location }}</span></span>@endif
    </div>

    <div class="oleh-oleh-card-body">
        <div class="oleh-oleh-card-heading">
            <h3 @class(['oleh-oleh-title-'.($sample['image'] ?? '') => $sample !== null])>
                @if($business)<a href="{{ route('umkm.show', $business->slug) }}">{{ $name }}</a>@else{{ $name }}@endif
            </h3>
            @if($sample)
                <span class="oleh-oleh-rating"><x-explore.oleh-oleh-icon name="star" /><strong>{{ $sample['rating'] }}</strong> ({{ $sample['reviews'] }})</span>
            @endif
        </div>
        <p class="oleh-oleh-description">{{ $sample['description'] ?? ($business->summary ?: $business->description) }}</p>
        <p class="oleh-oleh-price">
            @if($sample)
                <strong>{{ $sample['price'] }}</strong> <span>/ {{ $sample['unit'] }}</span>
            @else
                <span>Harga belum tersedia</span>
            @endif
        </p>
        <div class="oleh-oleh-card-actions">
            @foreach($actions as $action)
                @if($action['url'])
                    <a href="{{ $action['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $action['label'] }} — {{ $name }}"><x-explore.oleh-oleh-icon :name="$action['icon']" />{{ $action['label'] }}</a>
                @else
                    <button type="button" disabled aria-label="{{ $action['label'] }} belum tersedia"><x-explore.oleh-oleh-icon :name="$action['icon']" />{{ $action['label'] }}</button>
                @endif
            @endforeach
        </div>
    </div>
</article>
