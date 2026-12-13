@extends('layouts.admin')
@section('title', 'Review Foto Katalog')
@section('admin-main-class', 'es-admin-operations')

@section('content')
    <x-explore.admin-operations-heading title="Review Foto Katalog" description="Periksa foto paket privat dan catat hak penggunaannya sebelum pemasangan ke draf katalog." />

    <section class="es-ops-list" aria-labelledby="catalog-photo-list">
        <h2 id="catalog-photo-list">Foto Terdaftar</h2>
        @if($reviews->isEmpty())
            <x-explore.admin-empty label="Belum ada foto paket yang didaftarkan untuk review." />
        @else
            <div class="es-admin-table-scroll" tabindex="0" role="region" aria-labelledby="catalog-photo-list">
                <table class="es-admin-table">
                    <thead><tr>@foreach(['Paket dan foto', 'Referensi target', 'Status', 'Aksi'] as $column)<th scope="col">{{ $column }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach($reviews as $photo)
                            <tr>
                                <td>{{ $photo->batch }}<small>{{ $photo->asset_path }}</small></td>
                                <td>{{ $photo->source_ref ?? 'Belum terpetakan' }}</td>
                                <td>
                                    @if($photo->attached_path !== null)
                                        <x-explore.status-badge tone="success">Pernah dipasang</x-explore.status-badge>
                                    @elseif($photo->approved_at !== null && $photo->approved_by !== null)
                                        <x-explore.status-badge tone="success">Disetujui</x-explore.status-badge>
                                    @else
                                        <x-explore.status-badge tone="warning">Menunggu izin</x-explore.status-badge>
                                    @endif
                                </td>
                                <td><a href="{{ route('admin.catalog-photo-reviews.show', $photo->id) }}" aria-label="Periksa foto {{ $photo->id }}">Periksa</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-explore.admin-pagination :paginator="$reviews" />
        @endif
    </section>
@endsection
