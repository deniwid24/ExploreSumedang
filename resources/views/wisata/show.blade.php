@extends('layouts.public-v2')

@section('back-url', route('wisata.index'))
@section('back-label', 'Kembali ke katalog wisata')
@php($pageTitle = $destination->name)

@section('content')
    <x-explore.detail-page :record="$destination" :category-url="route('wisata.index', ['category' => $destination->category->slug])"
        description-title="Tentang destinasi" information-label="Informasi kunjungan">
        <section class="es-card es-section-stack" aria-labelledby="detail-facilities">
            <h2 id="detail-facilities">Fasilitas</h2>
            <p class="es-public-muted">Informasi fasilitas belum tersedia.</p>
        </section>

        <x-slot:facts>
            <section class="es-section-stack" aria-labelledby="detail-tickets">
                <h2 id="detail-tickets">Tiket masuk</h2>
                <p class="es-detail__price">{{ \App\Http\PublicCatalog::ticketPrice($destination->ticket_price) ?? 'Belum tersedia' }}</p>
            </section>
            <section class="es-section-stack" aria-labelledby="detail-hours">
                <h2 id="detail-hours">Jam operasional</h2>
                <x-explore.opening-hours :hours="$destination->opening_hours" />
            </section>
            <x-explore.detail-location :address="$destination->address" :district="$destination->district" :maps-url="$destination->maps_url" />
            <section class="es-section-stack" aria-labelledby="detail-contact">
                <h2 id="detail-contact">Kontak pengelola</h2>
                <p class="es-public-muted">Kontak publik belum tersedia.</p>
            </section>
        </x-slot:facts>

        @if($destination->maps_url)
            <x-slot:actions>
                <a class="es-button es-button--primary" href="{{ $destination->maps_url }}" target="_blank" rel="noopener noreferrer">Lihat di Google Maps <span aria-hidden="true">↗</span></a>
            </x-slot:actions>
        @endif
    </x-explore.detail-page>
@endsection
