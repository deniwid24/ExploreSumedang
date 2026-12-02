@extends('layouts.admin')
@section('title', 'Kelola Kategori')
@section('admin-main-class', 'es-admin-categories')

@section('content')
    <section class="es-admin-category-hero">
        <div class="es-admin-heading">
            <div>
                <x-explore.breadcrumb :items="[['label' => 'Portal Admin'], ['label' => 'Kelola Kategori']]" admin />
                <h1>Kelola Kategori</h1>
                <p>Kelola klasifikasi destinasi wisata dan usaha lokal Sumedang.</p>
            </div>
            <a class="es-button es-button--primary" href="{{ route('admin.categories.create') }}"><x-explore.admin-icon name="add" />Tambah Kategori</a>
        </div>
        <div class="es-admin-category-hero__summary">
            <span><x-explore.admin-icon name="summary" /></span>
            <div><small>Ringkasan sistem</small><strong>{{ $activeCount }} kategori aktif dari {{ $distribution->sum() }} kategori</strong></div>
        </div>
    </section>

    <div class="es-admin-category-layout">
        <section class="es-admin-panel es-admin-category-data" aria-label="Data kategori">
            <x-explore.admin-filter :action="route('admin.categories.index')" :reset="route('admin.categories.index')" :search="$search" placeholder="Cari nama atau slug kategori…" compact>
                <x-explore.admin-select name="type" label="Kelompok entri" prompt="Semua kelompok entri" :options="['destination' => 'Wisata', 'umkm' => 'UMKM']" :value="$type" />
                <x-explore.admin-select name="usage" label="Pemakaian" prompt="Semua pemakaian" :options="['used' => 'Digunakan', 'unused' => 'Belum digunakan']" :value="$usage" />
                <x-explore.admin-select name="active" label="Status" prompt="Semua status" :options="['1' => 'Aktif', '0' => 'Nonaktif']" :value="$active" />
            </x-explore.admin-filter>

            <x-explore.admin-table label="Daftar kategori" :columns="['Ikon', 'Nama Kategori', 'Kelompok Entri', 'Total Entri', 'Slug URL', 'Status', 'Aksi']" :paginator="$categories">
                @foreach($categories as $category)
                    <tr>
                        <td><span class="es-admin-category-icon"><x-explore.admin-icon :name="$category->type === 'destination' ? 'destination' : 'stat-business'" /></span></td>
                        <th scope="row"><a href="{{ route('admin.categories.show', $category) }}">{{ $category->name }}</a>
                            @if($category->description)<small>{{ \Illuminate\Support\Str::limit($category->description, 96) }}</small>@endif
                        </th>
                        <td><span class="es-admin-category-pill">{{ $category->type === 'destination' ? 'Wisata' : 'UMKM' }}</span></td>
                        <td>{{ $category->destinations_count + $category->umkms_count + $category->partner_applications_count }}</td>
                        <td><code>{{ $category->slug }}</code></td>
                        <td><x-explore.admin-badge :status="$category->is_active ? 'active' : 'inactive'" /></td>
                        <td><div class="es-admin-row-actions">
                            <a href="{{ route('admin.categories.edit', $category) }}" aria-label="Edit {{ $category->name }}"><x-explore.admin-icon name="edit" /></a>
                        </div></td>
                    </tr>
                @endforeach
            </x-explore.admin-table>
        </section>

        <aside class="es-admin-category-sidebar">
            <section class="es-admin-panel">
                <div class="es-admin-category-aside-heading"><span><x-explore.admin-icon name="shield" /></span><div><h2>Dependensi Data</h2><p>Proteksi integritas</p></div></div>
                <p>Pemakaian mencakup destinasi, UMKM, pengajuan mitra, dan data yang telah dihapus dari katalog.</p>
                <div class="es-admin-info">Kategori yang masih digunakan dapat dinonaktifkan. Entri terkait disembunyikan dari katalog publik dan kategorinya tidak tersedia untuk pendaftaran.</div>
            </section>
            <section class="es-admin-panel">
                <h2>Distribusi Kategori</h2>
                <dl class="es-admin-definition"><div><dt>Wisata</dt><dd>{{ $distribution->get('destination', 0) }}</dd></div><div><dt>UMKM</dt><dd>{{ $distribution->get('umkm', 0) }}</dd></div></dl>
            </section>
        </aside>
    </div>
@endsection
