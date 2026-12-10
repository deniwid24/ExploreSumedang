@props(['cards', 'showContact' => false, 'showSummary' => false, 'homeLabels' => null, 'showMeta' => false, 'catalogVariant' => null, 'priceNote' => null, 'emptyTitle' => 'Belum ada rekomendasi', 'emptyMessage' => 'Wisata dan usaha yang sudah dipublikasikan akan muncul di sini.'])

@if($cards->isEmpty())
    <x-explore.empty-state :empty-title="$emptyTitle" :empty-message="$emptyMessage" />
@else
    <div class="es-catalog-grid">
        @foreach($cards as $card)
            <x-explore.catalog-card :card="$card" :show-contact="$showContact" :show-summary="$showSummary" :home-labels="$homeLabels"
                :show-meta="$showMeta || $homeLabels !== null" :catalog-variant="$catalogVariant" :price-note="$priceNote" />
        @endforeach
    </div>
@endif
