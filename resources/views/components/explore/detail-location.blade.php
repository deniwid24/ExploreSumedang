@props(['address', 'district', 'mapsUrl'])

<section class="es-section-stack" aria-labelledby="detail-location">
    <h2 id="detail-location">Lokasi</h2>
    @if(filled($address) || filled($district))
        @if(filled($address)) <p class="es-detail__text">{{ $address }}</p> @endif
        @if(filled($district)) <p>{{ $district }}</p> @endif
    @else
        <p class="es-public-muted">Alamat belum tersedia.</p>
    @endif
    @unless($mapsUrl)
        <p class="es-public-muted">Koordinat belum tersedia.</p>
    @endunless
</section>
