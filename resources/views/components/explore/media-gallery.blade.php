@props(['images', 'name'])

@php
    $photos = $images->map(fn ($image) => [
        'url' => $image->public_url,
        'alt' => $image->alt_text,
        'caption' => $image->caption,
    ])->filter(fn (array $photo) => $photo['url'] !== null)->values();
@endphp

<section class="es-media-gallery" aria-label="Galeri foto" data-es-gallery>
    @forelse($photos as $photo)
        <figure class="es-media-gallery__photo" data-es-gallery-slide>
            <a class="es-media-gallery__image" href="{{ $photo['url'] }}" target="_blank" rel="noopener noreferrer">
                <img src="{{ $photo['url'] }}" width="960" height="720" alt="{{ filled($photo['alt']) ? $photo['alt'] : 'Foto '.$name.' '.$loop->iteration }}"
                    @if(!$loop->first) loading="lazy" @endif decoding="async">
            </a>
            @if(filled($photo['caption']))
                <figcaption>{{ $photo['caption'] }}</figcaption>
            @endif
        </figure>
    @empty
        <div class="es-media-gallery__placeholder">
            <x-explore.landscape />
            <p>Foto belum tersedia</p>
        </div>
    @endforelse

    @if($photos->count() > 1)
        <div class="es-media-gallery__controls" data-es-gallery-controls hidden>
            @if($photos->count() <= 8)
                <div class="es-media-gallery__markers" aria-hidden="true">
                    @foreach($photos as $photo)
                        <span data-es-gallery-marker @class(['is-current' => $loop->first])></span>
                    @endforeach
                </div>
            @endif
            <x-explore.button variant="secondary" icon type="button" aria-label="Foto sebelumnya" data-es-gallery-prev>
                <x-explore.figma-icon name="previous" detail />
            </x-explore.button>
            <p class="es-media-gallery__counter">
                <x-explore.figma-icon name="camera" detail />
                <span class="sr-only" role="status" aria-atomic="true" data-es-gallery-status>Foto 1 dari {{ $photos->count() }}</span>
                <span aria-hidden="true" data-es-gallery-counter>1 / {{ $photos->count() }} Foto</span>
            </p>
            <x-explore.button variant="secondary" icon type="button" aria-label="Foto berikutnya" data-es-gallery-next>
                <x-explore.figma-icon name="next" detail />
            </x-explore.button>
        </div>
    @endif
</section>
