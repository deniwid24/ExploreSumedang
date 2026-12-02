@extends('layouts.admin')
@section('title', 'Rating & Ulasan')
@section('admin-main-class', 'es-admin-operations es-ops-reviews')

@section('content')
    <x-explore.admin-operations-heading title="Rating & Ulasan" description="Pantau rating dan tinjau ulasan pengunjung Explore Sumedang.">
        <x-explore.button variant="secondary" disabled>Ekspor Data</x-explore.button>
        <x-explore.button disabled>Moderasi Ulasan</x-explore.button>
    </x-explore.admin-operations-heading>

    <div class="es-admin-stat-grid es-ops-stats">
        <x-explore.admin-stat label="Total Ulasan" value="—" icon="ops-review-total" hint="Data ulasan belum tersedia" />
        <x-explore.admin-stat label="Rating Rata-rata" value="—" icon="ops-rating" tone="gold" hint="Rating belum tersedia" />
        <x-explore.admin-stat label="Antrean Moderasi" value="—" icon="ops-moderation" hint="Antrean belum tersedia" />
        <x-explore.admin-stat label="Ulasan Disembunyikan" value="—" icon="ops-hidden-review" tone="gold" hint="Status moderasi belum tersedia" />
    </div>

    <x-explore.admin-operations-note heading="Kebijakan Netralitas Moderasi" icon="shield">
        Modul ulasan belum tersedia. Pencarian, filter, ekspor, dan tindakan moderasi akan tersedia setelah penyimpanan ulasan diimplementasikan.
    </x-explore.admin-operations-note>

    <fieldset disabled class="es-admin-filter es-ops-disabled-filters" aria-label="Filter ulasan belum tersedia">
        <div class="es-admin-filter__fields">
            <label class="es-admin-search"><span class="sr-only">Cari ulasan</span><x-explore.admin-icon name="search" /><input type="search" placeholder="Cari ulasan…"></label>
            <x-explore.admin-select name="rating" label="Rating" :options="[]" prompt="Semua rating" />
            <x-explore.admin-select name="category" label="Kategori" :options="[]" prompt="Semua kategori" />
            <x-explore.admin-select name="status" label="Status moderasi" :options="[]" prompt="Semua status" />
        </div>
    </fieldset>

    <section class="es-ops-list" aria-labelledby="es-reviews-heading">
        <h2 id="es-reviews-heading">Daftar Ulasan Pengunjung</h2>
        <div class="es-admin-table-scroll" tabindex="0" role="region" aria-labelledby="es-reviews-heading">
            <table class="es-admin-table">
                <thead><tr>@foreach(['Pengunjung', 'Tempat & Usaha', 'Rating & Ulasan', 'Tanggal', 'Status', 'Aksi'] as $column)<th scope="col">{{ $column }}</th>@endforeach</tr></thead>
                <tbody></tbody>
            </table>
        </div>
        <x-explore.admin-empty label="Data dan antrean ulasan belum tersedia." />
    </section>
@endsection
