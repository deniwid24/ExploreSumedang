@extends('layouts.admin')
@section('title', 'Kelola Akun Mitra')
@section('admin-main-class', 'es-admin-operations es-ops-partners')

@section('content')
    <x-explore.admin-operations-heading title="Kelola Akun Mitra" description="Tinjau pengajuan kemitraan dan kelola akses akun mitra Explore Sumedang.">
        <a class="es-button es-button--secondary" href="{{ route('admin.reports.index') }}"><x-explore.admin-icon name="reports" />Laporan Mitra</a>
        <x-explore.button disabled>Tambah Mitra Internal</x-explore.button>
    </x-explore.admin-operations-heading>

    <div class="es-admin-stat-grid es-ops-stats">
        <x-explore.admin-stat label="Antrean Pengajuan" :value="$pending" icon="ops-pending" tone="gold" hint="Menunggu peninjauan" />
        <x-explore.admin-stat label="Mitra Aktif" :value="$active" icon="ops-active" hint="Memiliki akses operasional" />
        <x-explore.admin-stat label="Email Terverifikasi" :value="$verified" icon="ops-verified" hint="Pengajuan dengan email terverifikasi" />
        <x-explore.admin-stat label="Ditangguhkan" :value="$suspended" icon="ops-suspended" tone="gold" hint="Akses operasional dicabut" />
    </div>

    <x-explore.admin-operations-note heading="Prosedur Persetujuan Mitra" icon="shield">
        Persetujuan memerlukan email terverifikasi dan kategori UMKM aktif yang diizinkan. Usaha baru tersimpan sebagai draf. Akun mitra diajukan melalui form registrasi.
    </x-explore.admin-operations-note>

    <nav class="es-ops-tabs" aria-label="Status pengajuan mitra">
        @foreach(['pending' => 'Antrean Pengajuan', 'approved' => 'Mitra Aktif', 'suspended' => 'Ditangguhkan'] as $key => $label)
            <a href="{{ route('admin.partners.index', ['status' => $key]) }}" @if($status === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    <x-explore.admin-filter compact :action="route('admin.partners.index')" :reset="route('admin.partners.index')" :search="$search" placeholder="Cari nama calon mitra atau usaha…">
        <x-explore.admin-select name="status" label="Status pengajuan" :options="['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'suspended' => 'Ditangguhkan', 'all' => 'Seluruh status']" :value="$status" prompt="Status pengajuan" />
        <x-explore.admin-select name="category" label="Kategori" :options="$categories" :value="$category" prompt="Semua kategori" />
        <x-explore.admin-select name="email_status" label="Verifikasi email" :options="['verified' => 'Terverifikasi', 'unverified' => 'Belum terverifikasi']" :value="$emailStatus" prompt="Status email" />
    </x-explore.admin-filter>

    <div class="es-ops-partners__split">
        <section class="es-ops-list" aria-labelledby="es-ops-partner-table">
            <h2 id="es-ops-partner-table">Daftar Pengajuan</h2>
            <x-explore.admin-table label="Daftar pengajuan mitra" :columns="['Calon Mitra & Usaha', 'Kategori', 'Status Email', 'Status Pengajuan', 'Aksi']" :paginator="$applications">
                @foreach($applications as $application)
                    <tr>
                        <th scope="row">{{ $application->user?->name ?? 'Akun dihapus' }}<small>{{ $application->business_name }}</small></th>
                        <td>{{ $application->category?->name ?? 'Kategori dihapus' }}</td>
                        <td><x-explore.admin-badge :status="$application->user?->hasVerifiedEmail() ? 'active' : 'pending'" :label="$application->user?->hasVerifiedEmail() ? 'Terverifikasi' : 'Belum terverifikasi'" /></td>
                        <td>
                            <x-explore.admin-partner-status :$application />
                            @if($application->status === 'approved' && $application->user?->isSuspendedPartner())
                                <small>Akses ditangguhkan</small>
                            @endif
                        </td>
                        <td><a class="es-ops-link" href="{{ route('admin.partners.show', $application) }}" aria-label="Detail pengajuan {{ $application->business_name }}">Detail</a></td>
                    </tr>
                @endforeach
            </x-explore.admin-table>
        </section>
        <aside class="es-admin-panel es-ops-preview">
            <h2>Detail Pengajuan</h2>
            <p>Pilih pengajuan untuk melihat identitas, status verifikasi email, dan tindakan yang tersedia.</p>
        </aside>
    </div>
@endsection
