@extends('layouts.admin')
@section('title', $category->exists ? 'Edit Kategori' : 'Tambah Kategori')

@section('content')
    <div class="es-admin-heading">
        <div>
            <x-explore.breadcrumb :items="[['label' => 'Kelola Kategori', 'href' => route('admin.categories.index')], ['label' => $category->exists ? 'Edit' : 'Tambah']]" />
            <h1>{{ $category->exists ? 'Edit Kategori' : 'Tambah Kategori' }}</h1>
        </div>
        <a class="es-button es-button--secondary" href="{{ route('admin.categories.index') }}">Kembali</a>
    </div>

    @if($errors->any())<x-explore.alert tone="danger">Periksa kembali kolom yang ditandai.</x-explore.alert>@endif

    <form class="es-admin-editor" method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
        @csrf
        @if($category->exists)@method('PATCH')@endif
        <section class="es-admin-panel">
            <div class="es-admin-form-grid">
                <x-explore.auth-field name="name" label="Nama kategori" :value="old('name', $category->name)" maxlength="100" required />
                <x-explore.auth-field name="slug" label="Slug URL" :value="$protected ? $category->slug : old('slug', $category->slug)"
                    maxlength="150" :readonly="$protected" :hint="$protected ? 'Slug kategori inti tetap.' : 'Huruf kecil, angka, dan tanda hubung.'" required />
                @if($protected || $used)
                    <input type="hidden" name="type" value="{{ $category->type }}">
                    <x-explore.auth-field name="type_display" label="Tipe" :value="$category->type === 'destination' ? 'Wisata' : 'UMKM'" readonly />
                    @error('type')<x-explore.validation-error>{{ $message }}</x-explore.validation-error>@enderror
                @else
                    <x-explore.auth-field name="type" label="Tipe" control="select" :options="['destination' => 'Wisata', 'umkm' => 'UMKM']"
                        :value="old('type', $category->type)" placeholder-option="Pilih tipe" required />
                @endif
                <x-explore.auth-field name="sort_order" label="Urutan" type="number" min="0" max="65535" :value="old('sort_order', $category->sort_order)" required />
                <x-explore.auth-field name="is_active" label="Status" control="select" :options="[1 => 'Aktif', 0 => 'Nonaktif']"
                    :value="old('is_active', (int) $category->is_active)" hint="Kategori nonaktif menyembunyikan seluruh entri terkait di katalog publik dan dikeluarkan dari pilihan pendaftaran." required />
            </div>
            <x-explore.auth-field name="description" label="Deskripsi" control="textarea" :value="old('description', $category->description)" maxlength="2000" />
        </section>
        <div class="es-admin-actions"><x-explore.button type="submit">Simpan Kategori</x-explore.button>
            <a class="es-button es-button--secondary" href="{{ route('admin.categories.index') }}">Batal</a></div>
    </form>
@endsection
