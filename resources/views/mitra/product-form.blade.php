@extends('layouts.mitra')
@php
    $tourism = $business?->category?->slug === 'jasa-wisata';
    $productKinds = \App\Http\TourismListing::productKinds($business);
@endphp
@section('title', $product->exists ? 'Edit Produk' : 'Tambah Produk')
@section('partner-header', 'products')
@section('partner-main-class', 'es-partner-product-editor')

@section('content')
    <x-explore.partner-heading :title="$product->exists ? 'Edit Produk' : 'Tambah Produk'" :description="$business->name" />
    <a class="es-partner-text-link" href="{{ route('mitra.products.index', ['usaha' => $business->getKey()]) }}">Kembali ke Produk dan Menu</a>
    @if($tourism)
        <p>Gunakan Produk wisata untuk tiket, paket tur atau wahana. Masukkan harga per satuan dalam rupiah, atau 0 untuk gratis.</p>
        @if($business->status !== 'published')
            <p>Profil belum terbit. Produk dapat disimpan dan baru terlihat oleh pengunjung setelah admin menerbitkan profil.</p>
        @endif
    @endif
    <form class="es-partner-card es-partner-form" method="POST" enctype="multipart/form-data"
        action="{{ $product->exists ? route('mitra.products.update', [$business, $product]) : route('mitra.products.store', $business) }}">
        @csrf
        @if($product->exists)@method('PATCH')@endif
        <x-explore.auth-field name="name" label="Nama produk" :placeholder="$tourism ? 'Contoh: Tiket masuk dewasa' : null" :value="old('name', $product->name)" maxlength="150" required />
        <x-explore.auth-field name="kind" label="Jenis produk" control="select" :options="$productKinds" :value="old('kind', $product->kind)" required />
        <x-explore.auth-field name="description" label="Deskripsi" control="textarea" rows="3" maxlength="5000" :value="old('description', $product->description)" />
        <div class="es-partner-coordinates">
            <x-explore.auth-field name="price_rupiah" label="Harga (Rp)" type="number" inputmode="numeric" min="0" max="4294967295" step="1"
                :value="old('price_rupiah', $product->price_rupiah)" required />
            <x-explore.auth-field name="unit" label="Satuan" :value="old('unit', $product->unit)" maxlength="40"  :placeholder="$tourism ? 'orang, tiket, paket, atau rombongan' : 'porsi, gelas, atau buah'" required />
        </div>
        <x-explore.auth-field name="status" label="Status publikasi produk" control="select" :options="\App\Models\UmkmProduct::STATUSES" :value="old('status', $product->status)"
            hint="Produk terbit dapat tampil saat usaha sudah ditayangkan di katalog publik." required />
        <x-explore.auth-field name="is_available" label="Ketersediaan" control="select" :options="[1 => 'Tersedia', 0 => 'Tidak tersedia']"
            :value="old('is_available', (int) $product->is_available)" required />
        @if($product->photo_path)
            <div class="es-partner-photo es-partner-product__photo">
                <img src="{{ route('mitra.products.photo', [$business, $product]) }}" class="es-partner-photo__image" alt="Foto produk saat ini">
            </div>
        @endif
        <x-explore.auth-field name="photo" label="Foto produk" type="file" accept="image/jpeg,image/png,image/webp" hint="JPG, PNG, atau WebP hingga 4 MB." />
        <x-explore.button type="submit">Simpan Produk</x-explore.button>
    </form>
@endsection
