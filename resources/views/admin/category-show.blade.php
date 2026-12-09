@extends('layouts.admin')
@php($pageTitle = $category->name)

@section('content')
    <div class="es-admin-heading">
        <div>
            <x-explore.breadcrumb :items="[['label' => 'Kelola Kategori', 'href' => route('admin.categories.index')], ['label' => 'Detail']]" />
            <h1>{{ $category->name }}</h1>
        </div>
        <div class="es-admin-actions">
            <a class="es-button es-button--secondary" href="{{ route('admin.categories.index') }}">Kembali</a>
            <a class="es-button es-button--primary" href="{{ route('admin.categories.edit', $category) }}">Edit Kategori</a>
        </div>
    </div>

    @error('category')<x-explore.alert tone="danger">{{ $message }}</x-explore.alert>@enderror

    <section class="es-admin-panel">
        <h2>Detail dan Pemakaian</h2>
        <dl class="es-admin-definition">
            <div><dt>Slug</dt><dd>{{ $category->slug }}</dd></div>
            <div><dt>Tipe</dt><dd>{{ $category->type === 'destination' ? 'Wisata' : 'UMKM' }}</dd></div>
            <div><dt>Status</dt><dd><x-explore.admin-badge :status="$category->is_active ? 'active' : 'inactive'" /></dd></div>
            <div><dt>Urutan</dt><dd>{{ $category->sort_order }}</dd></div>
            <div><dt>Destinasi, termasuk yang dihapus</dt><dd>{{ $category->destinations_count }}</dd></div>
            <div><dt>UMKM, termasuk yang dihapus</dt><dd>{{ $category->umkms_count }}</dd></div>
            <div><dt>Pengajuan mitra</dt><dd>{{ $category->partner_applications_count }}</dd></div>
        </dl>
        @if($category->description)<p class="es-admin-prose">{{ $category->description }}</p>@endif
    </section>

    @if($protected || $category->destinations_count + $category->umkms_count + $category->partner_applications_count > 0)
        <x-explore.alert tone="info">Kategori inti atau yang masih digunakan tidak dapat dihapus. Nonaktifkan kategori melalui formulir edit jika perlu.</x-explore.alert>
    @else
        <x-explore.admin-confirm id="delete-category" :action="route('admin.categories.destroy', $category)" label="Hapus Kategori"
            message="Kategori yang belum digunakan ini akan dihapus secara permanen." />
    @endif
@endsection
