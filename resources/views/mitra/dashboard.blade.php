@extends('layouts.mitra')
@section('title', 'Dashboard Mitra')
@section('partner-main-class', 'es-partner-dashboard')

@section('content')
    <x-explore.partner-heading title="Dashboard Mitra">
        <p class="es-partner-eyebrow">Area Pelaku Usaha <x-explore.status-badge tone="success"><x-explore.partner-icon name="check" /> Aktif</x-explore.status-badge></p>
    </x-explore.partner-heading>
    <x-explore.partner-business-select :$businesses :$business :destination="route('mitra.dashboard')" />

    @if($business)
        <section class="es-partner-card es-partner-hero" aria-labelledby="partner-business-title">
            <div class="es-partner-hero__gallery" data-partner-carousel aria-label="Foto sampul {{ $business->name }}">
                @if($business->images->count() > 1)
                    <button class="es-partner-carousel__button es-partner-carousel__button--previous" type="button" data-partner-carousel-previous aria-label="Foto sebelumnya">
                        <x-explore.partner-icon name="back" />
                    </button>
                @endif
                <div class="es-partner-hero__track" data-partner-carousel-track tabindex="0" role="group" aria-label="Foto usaha">
                    @forelse($business->images as $image)
                        <x-explore.partner-photo :$image :$business class="es-partner-hero__photo">
                            @unless($image->public_url)<span>Foto usaha belum tersedia</span>@endunless
                        </x-explore.partner-photo>
                    @empty
                        <x-explore.partner-photo :image="null" :$business class="es-partner-hero__photo">
                            <span>Foto usaha belum tersedia</span>
                        </x-explore.partner-photo>
                    @endforelse
                </div>
                @if($business->images->count() > 1)
                    <button class="es-partner-carousel__button es-partner-carousel__button--next" type="button" data-partner-carousel-next aria-label="Foto berikutnya">
                        <x-explore.partner-icon name="back" />
                    </button>
                @endif
            </div>
            <div class="es-partner-hero__details">
                <h2 id="partner-business-title">{{ $business->name }}</h2>
                <p>{{ $business->address }}</p>
            </div>
            <div class="es-partner-hero__actions">
                <a class="es-button es-button--secondary es-partner-pill" href="{{ route('mitra.profile.edit', ['usaha' => $business->getKey()]) }}"><x-explore.partner-icon name="edit-dashboard" />Edit Profil Usaha</a>
                @if($publicUrl)
                    <a class="es-partner-text-link" href="{{ $publicUrl }}">Katalog publik</a>
                @else
                    <span class="es-partner-small">{{ $business->status === 'archived' ? 'Diarsipkan' : ($business->status === 'draft' ? 'Draf' : 'Belum tampil di katalog') }}</span>
                @endif
            </div>
        </section>
        <section class="es-partner-card es-partner-description">
            <h2>Deskripsi Usaha</h2>
            <p>{{ filled($business->description) ? $business->description : 'Deskripsi usaha belum tersedia.' }}</p>
        </section>
        <div class="es-partner-stats">
            <a class="es-partner-card es-partner-stat" href="{{ route('mitra.products.index', ['usaha' => $business->getKey()]) }}">
                <h2><span><x-explore.partner-icon name="stat-products" /></span>Produk/Menu</h2>
                <strong>{{ number_format($productCount, 0, ',', '.') }}</strong><p>Item katalog</p>
            </a>
            <a class="es-partner-card es-partner-stat" href="{{ route('mitra.reviews.index', ['usaha' => $business->getKey()]) }}">
                <h2><span class="es-partner-stat__warm"><x-explore.partner-icon name="stat-rating" /></span>Rating</h2>
                <strong>{{ \App\Http\VisitorReviews::label($reviewSummary['average']) ?? '—' }}</strong>
                <p>{{ $reviewSummary['count'] ? $reviewSummary['count'].' ulasan' : 'Belum ada rating' }}</p>
            </a>
        </div>
        <section class="es-partner-latest">
            <header><h2>Review Terbaru</h2><a class="es-partner-text-link" href="{{ route('mitra.reviews.index', ['usaha' => $business->getKey()]) }}">Lihat Semua</a></header>
            @forelse($recentReviews as $review)
                <x-explore.partner-review :$review />
            @empty
                <div class="es-partner-card">Belum ada ulasan yang disetujui.</div>
            @endforelse
        </section>
    @else
        <div class="es-partner-card es-partner-empty">Belum ada usaha yang ditetapkan untuk akun ini.</div>
    @endif
@endsection
