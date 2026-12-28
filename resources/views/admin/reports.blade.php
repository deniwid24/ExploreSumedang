@extends('layouts.admin')
@section('title', 'Laporan')
@section('admin-main-class', 'es-admin-operations es-ops-reports')

@section('content')
    @php
        $sections = $report['sections'];
        $catalogTotal = $sections['Wisata']['Total'] + $sections['UMKM']['Total'];
    @endphp
    <x-explore.admin-operations-heading title="Laporan & Analitik" description="Ringkasan katalog, pengajuan, dan akun mitra untuk periode yang dipilih.">
        <a class="es-button es-button--primary" href="{{ route('admin.reports.export', array_filter($filters)) }}"><x-explore.admin-icon name="ops-export" />Unduh Laporan CSV</a>
        <a class="es-button es-button--secondary" href="{{ route('admin.complaints.index') }}">Buka pengaduan</a>
    </x-explore.admin-operations-heading>

    <div class="es-admin-stat-grid es-ops-stats">
        <x-explore.admin-stat label="Total Entri Katalog" :value="$catalogTotal" icon="ops-report-catalog" :hint="$sections['Wisata']['Total'].' wisata · '.$sections['UMKM']['Total'].' UMKM'" />
        <x-explore.admin-stat label="Akun Mitra Aktif" :value="$sections['Akun (seluruh kategori)']['Mitra dengan akses aktif']" icon="ops-report-partners" hint="Semua kategori, sesuai periode pembuatan akun" tone="gold" />
        <x-explore.admin-stat label="Total Pengajuan Mitra" :value="$sections['Pengajuan mitra']['Total']" icon="ops-report-feedback" hint="Semua status pada kategori dan periode pilihan" />
        <x-explore.admin-stat label="Statistik Penjelajahan" value="—" icon="ops-report-traffic" hint="Kunjungan dan tren belum tersedia" tone="gold" />
    </div>

    <form class="es-admin-panel es-ops-report-filter" action="{{ route('admin.reports.index') }}" method="GET" aria-label="Filter laporan">
        <x-explore.auth-field name="from" label="Dibuat mulai" type="date" :value="old('from', $filters['from'] ?? null)" />
        <x-explore.auth-field name="to" label="Dibuat sampai" type="date" :value="old('to', $filters['to'] ?? null)" />
        <x-explore.auth-field name="category" label="Kategori" control="select" :options="$categories" :value="old('category', $filters['category'] ?? null)" placeholder-option="Semua kategori" />
        <div class="es-ops-filter-actions">
            <x-explore.button type="submit">Terapkan</x-explore.button>
            <a class="es-button es-button--secondary" href="{{ route('admin.reports.index') }}">Reset</a>
            <x-explore.button variant="secondary" data-admin-print hidden>Cetak</x-explore.button>
        </div>
    </form>
    <x-explore.admin-operations-note heading="Cakupan Laporan">
        Periode mencakup kedua tanggal dan memakai tanggal pembuatan. Status mengikuti kondisi saat ini. Kategori menyaring katalog dan pengajuan. Distribusi merinci hingga 10 kategori terbanyak per kelompok.
    </x-explore.admin-operations-note>

    <section class="es-ops-list" aria-labelledby="es-report-preview">
        <h2 id="es-report-preview">Pratinjau Rekap Data</h2>
        <p class="es-ops-report-period">{{ $report['period'] }} · {{ $report['category'] }}</p>
        <div class="es-admin-table-scroll" tabindex="0" role="region" aria-labelledby="es-report-preview">
            <table class="es-admin-table">
                <thead><tr><th scope="col">Kelompok</th><th scope="col">Status</th><th scope="col">Jumlah</th></tr></thead>
                <tbody>
                    @foreach($sections as $section => $counts)
                        @foreach($counts as $label => $count)
                            <tr><th scope="row">{{ $section }}</th><td>{{ $label }}</td><td>{{ number_format($count, 0, ',', '.') }}</td></tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
    <x-explore.admin-empty label="Statistik rating, ulasan, kunjungan, tren, dan penggunaan AI belum tersedia." />
@endsection
