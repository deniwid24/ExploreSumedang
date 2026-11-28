@extends('layouts.public-v2')

@php
    $pageTitle = $business->name;
    $maps = $business->maps_url;
    $whatsapp = $business->whatsapp_url;
    $website = $business->public_website_url;
    $phone = $business->public_phone;
@endphp

@section('back-url', route('umkm.index', ['category' => $business->category->slug]))
@section('back-label', 'Kembali ke katalog usaha')

@section('content')
    <x-explore.detail-page :record="$business" :category-url="route('umkm.index', ['category' => $business->category->slug])"
        description-title="Tentang usaha" information-label="Informasi usaha">
        <section class="es-card es-section-stack" aria-labelledby="detail-products">
            <h2 id="detail-products">Produk dan menu</h2>
            <p class="es-public-muted">Katalog produk dan menu belum tersedia.</p>
        </section>

        <x-slot:facts>
            <x-explore.detail-location :address="$business->address" :district="$business->district" :maps-url="$maps" />
            @if(filled($business->opening_hours))
                <section class="es-section-stack" aria-labelledby="detail-hours">
                    <h2 id="detail-hours">Jam operasional</h2>
                    <x-explore.opening-hours :hours="$business->opening_hours" />
                </section>
            @endif
            <section class="es-section-stack" aria-labelledby="detail-contact">
                <h2 id="detail-contact">Kontak usaha</h2>
                @if($phone)
                    <p>{{ $phone }}</p>
                @elseif(!$website)
                    <p class="es-public-muted">Kontak publik belum tersedia.</p>
                @endif
                @if($website)
                    <a class="es-button es-button--secondary" href="{{ $website }}" target="_blank" rel="noopener noreferrer">Situs usaha <span aria-hidden="true">↗</span></a>
                @endif
            </section>
        </x-slot:facts>

        @if($maps || $whatsapp)
            <x-slot:actions>
                @if($maps)
                    <a class="es-button es-button--secondary" href="{{ $maps }}" target="_blank" rel="noopener noreferrer">Lihat di Google Maps <span aria-hidden="true">↗</span></a>
                @endif
                @if($whatsapp)
                    <a class="es-button es-button--primary" href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer">Hubungi via WhatsApp <span aria-hidden="true">↗</span></a>
                @endif
            </x-slot:actions>
        @endif
    </x-explore.detail-page>
@endsection
