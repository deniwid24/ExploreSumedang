@extends('layouts.admin')
@section('title', 'Dashboard admin')
@section('admin-main-class', 'es-admin-dashboard')

@section('content')
    <div class="es-admin-heading">
        <div><h1>Dashboard</h1><p>Ringkasan metrik operasional platform ExploreSumedang.</p></div>
        <a class="es-button es-button--secondary" href="{{ route('admin.complaints.index') }}">Pengaduan ({{ $newComplaints }} baru)</a>
    </div>

    <div class="es-admin-stat-grid">
        <x-explore.admin-stat label="Total wisata" :value="$destinations->sum()" icon="stat-destination" :hint="$visibleDestinations.' tampil di katalog publik'" />
        <x-explore.admin-stat label="Total UMKM & usaha" :value="$businesses->sum()" icon="stat-business" tone="gold" :hint="$visibleBusinesses.' tampil di katalog publik'" />
        <x-explore.admin-stat label="Total akun mitra" :value="$partners" icon="stat-partner" hint="Akun dengan role mitra" />
        <x-explore.admin-stat label="Pengajuan mitra" :value="$applications" icon="stat-review" :hint="$pendingApplications.' menunggu peninjauan'" />
    </div>

    <div class="es-admin-dashboard__panels">
        <section class="es-admin-panel" aria-labelledby="publication-heading">
            <h2 id="publication-heading">Status Publikasi Katalog</h2>
            <p>Data tersimpan menurut status. Produk dihitung dari usaha yang belum dihapus.</p>
            <div class="es-admin-table-scroll" tabindex="0" role="region" aria-label="Status publikasi katalog">
                <table class="es-admin-table es-admin-table--compact">
                    <thead><tr><th scope="col">Katalog</th><th scope="col">Draf</th><th scope="col">Terbit</th><th scope="col">Arsip</th></tr></thead>
                    <tbody>
                        @foreach(['Wisata' => $destinations, 'UMKM' => $businesses, 'Produk dan menu' => $products] as $label => $totals)
                            <tr><th scope="row">{{ $label }}</th>
                                @foreach(array_keys(\App\Http\AdminCatalog::STATUSES) as $status)<td>{{ $totals->get($status, 0) }}</td>@endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
        <section class="es-admin-panel" aria-labelledby="performance-heading">
            <h2 id="performance-heading">Statistik Platform</h2>
            <dl class="es-ops-details">
                <div><dt>Rating rata-rata</dt><dd>{{ \App\Http\VisitorReviews::label($reviewTotals['average']) ?? 'Belum ada rating' }}</dd></div>
                <div><dt>Ulasan disetujui</dt><dd>{{ $reviewTotals['approved'] }}</dd></div>
                <div><dt>Menunggu moderasi</dt><dd>{{ $reviewTotals['pending'] }}</dd></div>
            </dl>
            <a class="es-button es-button--secondary" href="{{ route('admin.reviews.index') }}">Rating &amp; Ulasan</a>
        </section>
    </div>

    <section class="es-admin-panel" aria-labelledby="shortcuts-heading">
        <h2 id="shortcuts-heading">Kelola Data</h2>
        <div class="es-admin-actions es-admin-actions--shortcuts">
            <a class="es-button es-button--secondary" href="{{ route('admin.destinations.index') }}">Wisata</a>
            @foreach(\App\Http\PublicCatalog::BUSINESSES as $slug => $label)
                <a class="es-button es-button--secondary" href="{{ route('admin.umkms.index', ['category' => $slug]) }}">{{ $label }}</a>
            @endforeach
            <a class="es-button es-button--secondary" href="{{ route('admin.umkms.index') }}">Semua UMKM</a>
            <a class="es-button es-button--secondary" href="{{ route('admin.categories.index') }}">Kategori</a>
        </div>
    </section>
@endsection
