@props(['cards', 'showContact' => false, 'homeLabels' => null, 'emptyTitle' => 'Belum ada rekomendasi', 'emptyMessage' => 'Wisata dan usaha yang sudah dipublikasikan akan muncul di sini.'])

@if($cards->isEmpty())
    <x-explore.empty-state :empty-title="$emptyTitle" :empty-message="$emptyMessage" />
@else
    <div class="es-catalog-grid">
        @foreach($cards as $card)
            <x-explore.catalog-card :card="$card" :show-contact="$showContact" :home-labels="$homeLabels" />
        @endforeach
    </div>
@endif
