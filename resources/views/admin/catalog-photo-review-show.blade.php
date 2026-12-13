@extends('layouts.admin')
@section('title', 'Detail Review Foto')
@section('admin-main-class', 'es-admin-operations')

@section('content')
    <x-explore.admin-operations-heading title="Detail Review Foto" :description="$photo->batch">
        <a class="es-button es-button--secondary" href="{{ route('admin.catalog-photo-reviews.index') }}">Kembali ke daftar</a>
    </x-explore.admin-operations-heading>

    <section class="es-admin-panel es-ops-card" aria-labelledby="catalog-photo-preview">
        <h2 id="catalog-photo-preview">Pratinjau privat</h2>
        <a href="{{ route('admin.catalog-photo-reviews.preview', $photo->id) }}" target="_blank" rel="noopener noreferrer">
            <img width="480" src="{{ route('admin.catalog-photo-reviews.preview', $photo->id) }}" alt="Buka foto paket dalam ukuran penuh">
        </a>
        <dl class="es-ops-details">
            <div><dt>Berkas</dt><dd>{{ $photo->asset_path }}</dd></div>
            <div><dt>Target</dt><dd>{{ $target?->name ?? 'Belum terpetakan' }}@if($target instanceof \App\Models\UmkmProduct) · {{ $target->umkm?->name }}@endif</dd></div>
            <div><dt>Referensi sumber</dt><dd>{{ $photo->source_ref ?? 'Tidak tersedia' }}</dd></div>
            <div><dt>SHA-256</dt><dd><code>{{ $photo->sha256 }}</code></dd></div>
        </dl>
    </section>

    <section class="es-admin-panel es-ops-card" aria-labelledby="catalog-photo-rights">
        <h2 id="catalog-photo-rights">Hak Penggunaan</h2>
        @if($photo->approved_at !== null)
            <dl class="es-ops-details">
                <div><dt>Asal foto</dt><dd>{{ $origins[$photo->origin] ?? 'Tidak tersedia' }}</dd></div>
                <div><dt>Bukti izin</dt><dd class="es-review-text">{{ $photo->rights_evidence }}</dd></div>
                <div><dt>Disetujui pada</dt><dd>{{ $photo->approved_at }}</dd></div>
            </dl>
            @if($photo->attached_path === null)
                <form method="POST" action="{{ route('admin.catalog-photo-reviews.withdraw', $photo->id) }}" class="es-ops-form">
                    @csrf
                    <input type="hidden" name="revision" value="{{ $revision }}">
                    <div class="es-admin-actions"><x-explore.button type="submit" variant="secondary">Tarik persetujuan</x-explore.button></div>
                </form>
            @else
                <p>Foto ini sudah pernah dipasang ke katalog.</p>
            @endif
        @elseif($canApprove)
            <form method="POST" action="{{ route('admin.catalog-photo-reviews.approve', $photo->id) }}" class="es-ops-form">
                @csrf
                <input type="hidden" name="revision" value="{{ $revision }}">
                <x-explore.auth-field name="origin" label="Asal foto" control="select" placeholder-option="Pilih asal foto" :options="$origins" :value="old('origin')" required />
                <x-explore.auth-field name="rights_evidence" label="Bukti hak penggunaan" control="textarea" rows="4" maxlength="1000"
                    hint="Catat pemegang hak, sumber, serta rujukan izin penggunaan. Periksa ketentuan atribusi sebelum menyetujui." :value="old('rights_evidence')" required />
                <x-explore.auth-field name="confirmed" label="Saya sudah memeriksa hak penggunaan foto ini untuk target di atas." type="checkbox" :checked="(bool) old('confirmed')" required />
                <div class="es-admin-actions"><x-explore.button type="submit">Setujui hak penggunaan</x-explore.button></div>
            </form>
        @else
            <p>Persetujuan memerlukan target katalog yang cocok dan masih draf.</p>
        @endif
    </section>
@endsection
