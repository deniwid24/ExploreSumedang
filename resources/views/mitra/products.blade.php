@extends('layouts.mitra')
@php
    $tourism = $business?->category?->slug === 'jasa-wisata';
    $productKinds = \App\Http\TourismListing::productKinds($business);
@endphp
@section('title', $tourism ? 'Produk Wisata' : 'Produk dan Menu')
@section('partner-header', 'products')
@section('partner-main-class', 'es-partner-products')

@push('page-styles')
    <link rel="stylesheet" href="{{ asset('css/es-311.css') }}">
@endpush
@section('content')
    <x-explore.partner-heading :title="$tourism ? 'Produk Wisata' : 'Produk dan Menu'" :description="$tourism ? 'Kelola tiket, paket kunjungan dan wahana.' : 'Kelola produk dan menu yang tersedia di usaha Anda.'" />
    <x-explore.partner-business-select :$businesses :$business :destination="route('mitra.products.index')" />
    @if($business)
        @if($tourism)
            @if($business->status === 'published' && $business->published_at?->isPast() && $business->category->is_active)
                <a class="es-partner-text-link" href="{{ route('umkm.show', $business->slug) }}#detail-items">Lihat produk wisata yang terbit</a>
            @else
                <p>Produk hanya tampil untuk umum setelah profil dan produk berstatus Terbit serta kategori aktif.</p>
            @endif
        @endif
        <div class="es-partner-product-tools">
            <a class="es-button es-button--primary es-partner-add" href="{{ route('mitra.products.create', $business) }}"><x-explore.partner-icon name="plus" />Tambah Produk</a>
            <a class="es-partner-text-link" href="{{ route('mitra.products.index', ['usaha' => $business->getKey(), 'status' => 'trashed']) }}">Lihat Sampah</a>
            <form class="es-partner-product-search" method="GET" action="{{ route('mitra.products.index') }}">
                <input type="hidden" name="usaha" value="{{ $business->getKey() }}">
                <input type="hidden" name="kind" value="{{ $filters['kind'] }}">
                <div class="es-partner-search">
                    <label class="sr-only" for="partner-product-search">Cari produk atau menu</label><x-explore.partner-icon name="search" />
                    <input id="partner-product-search" type="search" name="q" value="{{ $filters['q'] }}" maxlength="150" placeholder="Cari produk atau menu…">
                    <button type="submit">Cari</button>
                </div>
                <details class="es-partner-extra-filters" @if($filters['status'] !== '' || $filters['availability'] !== '') open @endif>
                    <summary aria-label="Filter publikasi dan ketersediaan">Filter</summary>
                    <div class="es-partner-coordinates">
                        <x-explore.auth-field name="status" label="Publikasi" control="select" placeholder-option="Kecuali arsip"
                            :options="\App\Models\UmkmProduct::STATUSES + ['trashed' => 'Sampah']" :value="$filters['status']" />
                        <x-explore.auth-field name="availability" label="Ketersediaan" control="select" placeholder-option="Semua"
                            :options="[1 => 'Tersedia', 0 => 'Tidak tersedia']" :value="$filters['availability']" />
                    </div>
                    <x-explore.button type="submit" variant="secondary">Terapkan</x-explore.button>
                </details>
            </form>
            <nav class="es-partner-chips" aria-label="Jenis produk">
                @foreach(['' => 'Semua'] + $productKinds as $kind => $label)
                    <a href="{{ route('mitra.products.index', array_replace($filters, ['usaha' => $business->getKey(), 'kind' => $kind])) }}"
                        @if($kind === $filters['kind']) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        </div>
        <div class="es-partner-product-list">
            @forelse($products as $product)
                <article class="es-partner-card es-partner-product">
                    <div class="es-partner-photo es-partner-product__photo">
                        @if(!$product->trashed() && $product->photo_path)
                            <img class="es-partner-photo__image" src="{{ route('mitra.products.photo', [$business, $product]) }}" alt="">
                        @else
                            <x-explore.partner-icon name="photo-products" />
                        @endif
                    </div>
                    <div class="es-partner-product__copy">
                        <h2>{{ $product->name }}</h2>
                        <p>{{ $productKinds[$product->kind] }}</p>
                        <p class="es-partner-product__price">Rp {{ number_format($product->price_rupiah, 0, ',', '.') }} <small>/ {{ $product->unit }}</small></p>
                        @if($product->trashed())
                            <span class="es-partner-small">Di Sampah</span>
                        @else
                        <div class="es-partner-product__status">
                            <x-explore.status-badge :tone="$product->is_available ? 'success' : 'muted'">{{ $product->is_available ? 'Tersedia' : 'Tidak tersedia' }}</x-explore.status-badge>
                            <span class="es-partner-small">{{ \App\Models\UmkmProduct::STATUSES[$product->status] }}</span>
                        </div>
                        @endif
                    </div>
                    @if(!$product->trashed())
                    <div class="es-partner-product__actions">
                        <a class="es-button es-button--icon es-partner-icon-button" href="{{ route('mitra.products.edit', [$business, $product]) }}" aria-label="Edit {{ $product->name }}"><x-explore.partner-icon name="edit-product" /></a>
                        @if($product->status !== 'archived')
                            <x-explore.admin-confirm :id="'archive-product-'.$product->getKey()" :action="route('mitra.products.destroy', [$business, $product])"
                                :label="'Arsipkan '.$product->name" message="Produk yang diarsipkan disembunyikan dari katalog publik.">
                                <x-slot:trigger><x-explore.partner-icon name="archive-product" /></x-slot:trigger>
                            </x-explore.admin-confirm>
                        @endif
                    </div>
                    <div class="es311-trash">
                        <x-explore.admin-confirm :id="'trash-product-'.$product->getKey()"
                            :action="route('mitra.products.trash', [$business, $product])"
                            label="Hapus Produk"
                            :message="'Pindahkan '.$product->name.' ke Sampah? Produk tidak lagi tampil di katalog dan bisa dipulihkan sebagai draf.'">
                            <x-slot:fields><input type="hidden" name="confirm_trash" value="1"></x-slot:fields>
                        </x-explore.admin-confirm>
                    </div>
                    @else
                        <form class="es311-trash" method="POST" action="{{ route('mitra.products.restore', [$business, $product]) }}">
                            @csrf
                            @method('PATCH')
                            <x-explore.button type="submit" variant="secondary">Pulihkan sebagai draf</x-explore.button>
                        </form>
                    @endif
                </article>
            @empty
                <div class="es-partner-card es-partner-empty">
                    <p>Produk yang sesuai belum tersedia.</p>
                    @if(array_filter($filters, fn ($value) => $value !== '') !== [] || $products->currentPage() > 1)
                        <a class="es-partner-text-link" href="{{ route('mitra.products.index', ['usaha' => $business->getKey()]) }}">Reset pencarian dan filter</a>
                    @endif
                </div>
            @endforelse
        </div>
        <x-explore.admin-pagination :paginator="$products" />
    @else
        <div class="es-partner-card es-partner-empty">Belum ada usaha yang ditetapkan untuk akun ini.</div>
    @endif
@endsection
