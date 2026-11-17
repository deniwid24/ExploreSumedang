@props(['record' => null, 'photo' => null])

@if($record)
    @php
        $isBusiness = $record instanceof \App\Models\Umkm;
        $image = $photo ? asset('images/home/'.$photo.'.webp') : $record->images->first(fn ($image) => $image->public_url !== null)?->public_url;
        $category = $record->category->name;
        $tone = match (\Illuminate\Support\Str::slug($category)) {
            'kuliner', 'kerajinan' => 'rust',
            'kopi-lokal' => 'gold',
            default => $isBusiness ? 'rust' : 'green',
        };
    @endphp
    <article class="home-card">
        <a class="home-card-link" href="{{ route($isBusiness ? 'umkm.show' : 'wisata.show', $record->slug) }}">
            <div class="home-card-photo">
                @if($image)<img src="{{ $image }}" alt="" width="350" height="262" loading="lazy">@endif
                <span class="home-heart" aria-hidden="true"><i class="home-icon home-icon-heart"></i></span>
                <span @class(['home-card-badge', 'home-card-badge-'.$tone])>{{ $category }}</span>
            </div>
            <div class="home-card-body">
                <h3>{{ $record->name }}</h3>
                <p><i class="home-icon home-icon-pin" aria-hidden="true"></i>{{ $record->district }}</p>
            </div>
        </a>
        <div class="home-card-reviews" aria-hidden="true"><i class="home-icon home-icon-star"></i></div>
    </article>
@else
    <div class="home-card" aria-hidden="true">
        <div class="home-card-photo"></div>
        <div class="home-card-body"></div>
        <div class="home-card-reviews"></div>
    </div>
@endif
