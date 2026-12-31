@extends('layouts.admin')
@section('title', 'Detail Pengajuan Mitra')
@section('admin-main-class', 'es-admin-operations es-ops-detail')

@section('content')
    <x-explore.admin-operations-heading title="Detail Pengajuan Mitra" :description="$application->business_name">
        <a class="es-button es-button--secondary" href="{{ route('admin.partners.index') }}">Kembali ke daftar</a>
    </x-explore.admin-operations-heading>

    @if($errors->any())
        <x-explore.alert tone="danger"><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></x-explore.alert>
    @endif

    <div class="es-ops-settings__grid">
        <section class="es-admin-panel es-ops-card" aria-labelledby="es-applicant-heading">
            <h2 id="es-applicant-heading">Identitas dan Usaha</h2>
            <dl class="es-ops-details">
                <div><dt>Calon mitra</dt><dd>{{ $application->user?->name }}</dd></div>
                <div><dt>Email akun</dt><dd>{{ $application->user?->email }}</dd></div>
                <div><dt>Verifikasi email</dt><dd>{{ $application->user?->email_verified_at?->format('d/m/Y H:i') ?? 'Belum terverifikasi' }}</dd></div>
                <div><dt>WhatsApp</dt><dd>{{ $application->owner_whatsapp }}</dd></div>
                <div><dt>Kategori</dt><dd>{{ $application->category?->name ?? 'Kategori dihapus' }}</dd></div>
                <div><dt>Alamat dari pengajuan</dt><dd>{{ $application->business_address }}</dd></div>
                <div><dt>Pengajuan masuk</dt><dd>{{ $application->created_at?->format('d/m/Y H:i') }}</dd></div>
                <div><dt>Status pengajuan</dt><dd><x-explore.admin-partner-status :$application /></dd></div>
                @if($application->user?->role === 'mitra')
                    <div><dt>Akses mitra</dt><dd>
                        @if($application->user->isSuspendedPartner())
                            <x-explore.admin-badge status="suspended" label="Ditangguhkan" />
                        @else
                            <x-explore.admin-badge status="active" />
                        @endif
                    </dd></div>
                @endif
            </dl>
        </section>

        <section class="es-admin-panel es-ops-card" aria-labelledby="es-approval-heading">
            <h2 id="es-approval-heading">Tinjauan Admin</h2>
            @if($application->category?->slug === 'jasa-wisata' && in_array($application->status, ['pending', 'approved'], true))
                <p>Setelah persetujuan, buka <a class="es-reference-link" href="{{ route('admin.destinations.index', ['category_id' => $application->category_id]) }}">Data Wisata</a> untuk meninjau dan menerbitkan profil. Mitra mengatur produk dari akunnya.</p>
            @endif
            @if($application->status === 'pending')
                @if($canApprove)
                    <x-explore.admin-confirm id="approve-application" :action="route('admin.partners.decide', [$application, 'approve'])" label="Setujui Pengajuan"
                        message="Persetujuan mengaktifkan akun mitra dan membuat usaha berstatus draf. Masukkan alamat usaha yang boleh dipublikasikan."
                        method="POST" submit-variant="primary">
                        <x-slot:fields>
                            <x-explore.auth-field name="district" id="approve-district" label="Kecamatan" maxlength="100" required />
                            <x-explore.auth-field name="public_address" id="approve-public-address" label="Alamat usaha untuk katalog" control="textarea" maxlength="2000" rows="3" required />
                            <x-explore.auth-field name="reason" id="approve-reason" label="Alasan persetujuan" control="textarea" maxlength="800" rows="3" required />
                        </x-slot:fields>
                    </x-explore.admin-confirm>
                @else
                    <p>Persetujuan tersedia untuk akun calon mitra dengan email terverifikasi dan kategori UMKM yang diizinkan.</p>
                @endif
                <x-explore.admin-confirm id="reject-application" :action="route('admin.partners.decide', [$application, 'reject'])" label="Tolak Pengajuan"
                    message="Pengajuan ditutup dan alasan tersimpan dalam riwayat peninjauan." method="POST">
                    <x-slot:fields><x-explore.auth-field name="reason" id="reject-reason" label="Alasan penolakan" control="textarea" maxlength="800" rows="3" required /></x-slot:fields>
                </x-explore.admin-confirm>
            @else
                <dl class="es-ops-details">
                    <div><dt>Pemeriksa</dt><dd>{{ $application->reviewer?->name ?? 'Tidak tersedia' }}</dd></div>
                    <div><dt>Waktu keputusan</dt><dd>{{ $application->reviewed_at?->format('d/m/Y H:i') ?? 'Tidak tersedia' }}</dd></div>
                    <div><dt>Alasan keputusan</dt><dd>{{ $application->decision_reason ?? 'Tidak tersedia' }}</dd></div>
                    @if($application->approvedUmkm)
                        <div><dt>Usaha yang dibuat</dt><dd>
                            @unless($application->approvedUmkm->trashed())
                                <a class="es-ops-link" href="{{ route('admin.umkms.show', $application->approvedUmkm) }}">{{ $application->approvedUmkm->name }}</a>
                            @else
                                {{ $application->approvedUmkm->name }} (dihapus)
                            @endunless
                        </dd></div>
                    @endif
                </dl>
                @if($application->status === 'approved' && $application->user?->role === 'mitra')
                    @if($application->user->isSuspendedPartner())
                        <dl class="es-ops-details">
                            <div><dt>Waktu penangguhan</dt><dd>{{ $application->user->partner_suspended_at->format('d/m/Y H:i') }}</dd></div>
                            <div><dt>Alasan penangguhan</dt><dd>{{ $application->user->partner_suspension_reason }}</dd></div>
                        </dl>
                    @else
                        <x-explore.admin-confirm id="suspend-partner" :action="route('admin.partners.decide', [$application, 'suspend'])" label="Tangguhkan Akses"
                            message="Mitra kehilangan akses operasional dan sesi aktif. Publikasi tetap mengikuti status katalog." method="POST">
                            <x-slot:fields><x-explore.auth-field name="reason" id="suspend-reason" label="Alasan penangguhan" control="textarea" maxlength="800" rows="3" required /></x-slot:fields>
                        </x-explore.admin-confirm>
                    @endif
                @endif
            @endif
        </section>
    </div>
@endsection
