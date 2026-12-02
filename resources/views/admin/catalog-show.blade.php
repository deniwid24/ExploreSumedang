@extends('layouts.admin')
@section('title', $record->name)

@section('content')
    <div class="es-admin-heading">
        <div>
            <x-explore.breadcrumb :items="[['label' => $catalog->title(), 'href' => $catalog->route('index')], ['label' => 'Detail']]" />
            <h1>{{ $record->name }}</h1>
            <p>{{ $record->summary }}</p>
        </div>
        <div class="es-admin-actions">
            <a class="es-button es-button--secondary" href="{{ $catalog->route('index') }}">Kembali</a>
            <a class="es-button es-button--primary" href="{{ $catalog->route('edit', ['record' => $record->id]) }}">Edit Data</a>
            @if($publicUrl)<a class="es-button es-button--secondary" href="{{ $publicUrl }}">Lihat Publik</a>@endif
        </div>
    </div>

    <section class="es-admin-panel">
        <h2>Detail Data</h2>
        <dl class="es-admin-definition">
            <div><dt>Status publikasi</dt><dd><x-explore.admin-badge :status="$record->status" /> · {{ $publicUrl ? 'Tampil publik' : 'Tidak tampil publik' }}</dd></div>
            <div><dt>Kategori</dt><dd>{{ $record->category->name }} · {{ $record->category->is_active ? 'Aktif' : 'Nonaktif' }}</dd></div>
            <div><dt>Slug</dt><dd>{{ $record->slug }}</dd></div>
            <div><dt>Kecamatan</dt><dd>{{ $record->district }}</dd></div>
            <div><dt>Alamat</dt><dd>{{ $record->address }}</dd></div>
            <div><dt>Koordinat</dt><dd>{{ $record->latitude === null ? 'Belum diisi' : $record->latitude.', '.$record->longitude }}</dd></div>
            @if($catalog->destination)
                <div><dt>Tiket</dt><dd>{{ \App\Http\PublicCatalog::ticketPrice($record->ticket_price) ?? 'Belum tersedia' }}</dd></div>
            @else
                <div><dt>Kontak Publik</dt><dd>{{ $record->contact_phone ?? 'Belum diisi' }}</dd></div>
                <div><dt>Situs Web</dt><dd>{{ $record->website_url ?? 'Belum diisi' }}</dd></div>
            @endif
        </dl>
        <h3>Deskripsi</h3>
        <p class="es-admin-prose">{{ $record->description }}</p>
        <h3>Jam operasional</h3>
        <x-explore.opening-hours :hours="$record->opening_hours" />
    </section>

    <section class="es-admin-panel">
        <h2>Galeri</h2>
        <div class="es-admin-gallery">
            @forelse($record->images as $photo)
                @php($url = $photo->isManagedUpload() ? $catalog->route('photo', ['record' => $record->id, 'image' => $photo->id]) : $photo->public_url)
                @if($url)<img src="{{ $url }}" alt="{{ $photo->alt_text ?? '' }}" width="160" height="120">@else<p>Foto tidak tersedia.</p>@endif
            @empty
                <p>Belum ada foto.</p>
            @endforelse
        </div>
    </section>

    <x-explore.admin-confirm id="delete-record" :action="$catalog->route('destroy', ['record' => $record->id])" label="Hapus Data"
        message="Entri akan dihapus dari daftar dan katalog publik. Data dan galerinya tetap tersimpan untuk pemulihan internal." />
@endsection
