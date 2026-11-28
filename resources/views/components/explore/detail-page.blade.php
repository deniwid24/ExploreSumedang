@props(['record', 'categoryUrl', 'descriptionTitle', 'informationLabel'])

<article class="es-container es-public-page es-detail">
    <x-explore.media-gallery :images="$record->images" :name="$record->name" />

    <header class="es-detail__heading">
        <div class="es-detail__tags">
            <a class="es-button es-button--secondary" href="{{ $categoryUrl }}">{{ $record->category->name }}</a>
            @if($record->is_demo)
                <x-explore.status-badge tone="warning">Data contoh</x-explore.status-badge>
            @endif
        </div>
        <h1>{{ $record->name }}</h1>
        @if(filled($record->district))
            <p class="es-public-muted">{{ $record->district }}</p>
        @endif
        @if(filled($record->summary))
            <p>{{ $record->summary }}</p>
        @endif
    </header>

    @if(isset($actions) && $actions->hasActualContent())
        <nav class="es-card es-detail__actions" aria-label="Aksi kunjungan dan kontak">
            {{ $actions }}
        </nav>
    @endif

    <div class="es-detail__columns">
        <div class="es-section-stack">
            <section class="es-card es-section-stack" aria-labelledby="detail-description">
                <h2 id="detail-description">{{ $descriptionTitle }}</h2>
                @if(filled($record->description))
                    <p class="es-detail__text">{{ $record->description }}</p>
                @else
                    <p class="es-public-muted">Deskripsi belum tersedia.</p>
                @endif
            </section>

            {{ $slot }}

            <section class="es-card es-section-stack" aria-labelledby="detail-reviews">
                <h2 id="detail-reviews">Rating dan ulasan</h2>
                <p class="es-public-muted">Belum ada rating. Pengiriman ulasan belum tersedia.</p>
            </section>
        </div>

        <aside class="es-card es-detail__facts" aria-label="{{ $informationLabel }}">
            {{ $facts }}
        </aside>
    </div>

</article>
