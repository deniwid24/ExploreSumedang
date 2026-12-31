@extends('layouts.admin')
@section('title', $catalog->title())
@section('admin-main-class', 'es-admin-catalog es-admin-catalog--'.strtolower($catalog->label()))

@section('content')
    @php
        $description = match ($catalog->label()) {
            'Wisata' => 'Kelola data destinasi wisata, lokasi, jam operasional, tiket, dan informasi publik.',
            'Kuliner' => 'Kelola data direktori kuliner khas, rumah makan, kafe, dan sentra kuliner tradisional Sumedang.',
            'Oleh-Oleh' => 'Kelola direktori toko oleh-oleh dan buah tangan yang ditampilkan pada katalog publik.',
            'Kerajinan' => 'Kelola direktori usaha kerajinan, pengrajin, dan sentra kriya Sumedang.',
            default => 'Kelola data usaha lokal Sumedang, kategori, lokasi, galeri, dan publikasi.',
        };
        $columns = $catalog->destination
            ? ['Foto', 'Nama Wisata & Alamat', 'Kategori', 'Lokasi', 'Harga Tiket', 'Status', 'Aksi']
            : ['Foto', 'Nama Usaha & Pemilik', 'Kategori', 'Lokasi', 'Status', 'Aksi'];
        $breadcrumb = [['label' => 'Portal Admin'], ['label' => 'Data Tempat & Usaha'], ['label' => $catalog->label()]];
    @endphp

    @if($catalog->label() === 'UMKM')
        <div class="es-admin-catalog-trail"><x-explore.breadcrumb :items="$breadcrumb" admin /></div>
    @endif
    <div @class(['es-admin-heading', 'es-admin-heading--panel' => in_array($catalog->label(), ['Kuliner', 'Oleh-Oleh', 'UMKM'], true)])>
        <div>
            @unless($catalog->label() === 'UMKM')<x-explore.breadcrumb :items="$breadcrumb" admin />@endunless
            <h1>{{ $catalog->title() }}</h1>
            <p>{{ $description }}</p>
        </div>
        <div class="es-admin-actions">
            @if($catalog->variant !== 'kerajinan')
                <div class="es-admin-metric">
                    <x-explore.admin-icon :name="$catalog->destination ? 'destination' : 'stat-business'" />
                    <span>Data berstatus terbit <strong>{{ $totals->get('published', 0) }} / {{ $totals->sum() }}</strong></span>
                </div>
            @endif
            <a class="es-button es-button--primary" href="{{ $catalog->route('create') }}"><x-explore.admin-icon name="add" />Tambah {{ $catalog->label() }}</a>
        </div>
    </div>

    @if($catalog->variant === 'kerajinan')
        <div class="es-admin-stat-grid es-admin-stat-grid--three">
            <x-explore.admin-stat label="Total usaha kerajinan" :value="$totals->sum()" icon="craft-capacity" hint="Seluruh data aktif dan arsip" />
            <x-explore.admin-stat label="Status terbit" :value="$totals->get('published', 0)" icon="craft-published" :hint="$totals->get('draft', 0).' draf'" />
            <x-explore.admin-stat label="Sebaran usaha" :value="$districts" icon="craft-location" tone="gold" hint="Kecamatan tercatat" />
        </div>
    @endif

    <x-explore.admin-filter :action="route($catalog->destination ? 'admin.destinations.index' : 'admin.umkms.index')"
        :reset="$catalog->route('index')" :search="$filters['q']"
        :placeholder="$catalog->destination ? 'Cari nama wisata, alamat, kecamatan…' : 'Cari nama usaha, alamat, kecamatan…'"
        :summary="'Menampilkan '.$records->total().' entri '.$catalog->label()">
        @if($filters['category'] !== '')<input type="hidden" name="category" value="{{ $filters['category'] }}">@endif
        @unless($catalog->variant)
            <x-explore.admin-select name="category_id" label="Kategori" prompt="Semua kategori" :options="$categories->pluck('name', 'id')" :value="$filters['category_id']" />
        @endunless
        <x-explore.admin-select name="status" label="Status publikasi" prompt="Semua status" :options="\App\Http\AdminCatalog::STATUSES" :value="$filters['status']" />
    </x-explore.admin-filter>

    <x-explore.admin-table :label="$catalog->title()" :columns="$columns" :paginator="$records">
        @foreach($records as $record)
            @php
                $partnerRow = $catalog->destination && $record instanceof \App\Models\Umkm;
                $rowCatalog = $partnerRow ? new \App\Http\AdminCatalog(false) : $catalog;
                $cover = $record->images->first(fn ($image) => $image->public_url !== null);
                $photoUrl = $cover?->isManagedUpload() ? $rowCatalog->route('photo', ['record' => $record->id, 'image' => $cover->id]) : $cover?->public_url;
            @endphp
            <tr>
                <td>
                    @if($photoUrl)
                        <img class="es-admin-thumbnail" src="{{ $photoUrl }}" alt="{{ $cover->alt_text ?? '' }}" width="56" height="56" loading="lazy">
                    @else
                        <span class="es-admin-thumbnail es-admin-thumbnail--empty">Tanpa foto</span>
                    @endif
                </td>
                <th scope="row">
                    <a href="{{ $rowCatalog->route('show', ['record' => $record->id]) }}">{{ $record->name }}</a>
                    <small>{{ $record->address }}</small>
                    @if($partnerRow)<small>Mitra wisata</small>@endif
                    @if(!$catalog->destination && $record->owner)<small>{{ $record->owner->name }}</small>@endif
                </th>
                <td><span class="es-admin-category-pill">{{ $record->category->name }}</span></td>
                <td><span class="es-admin-location"><x-explore.admin-icon name="location" />{{ $record->district }}</span></td>
                @if($catalog->destination)<td>{{ $partnerRow ? 'Belum tersedia' : (\App\Http\PublicCatalog::ticketPrice($record->ticket_price) ?? 'Belum tersedia') }}</td>@endif
                <td><x-explore.admin-badge :status="$record->status" /></td>
                <td>
                    <div class="es-admin-row-actions">
                        <a href="{{ $rowCatalog->route('show', ['record' => $record->id]) }}" aria-label="Lihat {{ $record->name }}"><x-explore.admin-icon name="view" /></a>
                        <a href="{{ $rowCatalog->route('edit', ['record' => $record->id]) }}" aria-label="Edit {{ $record->name }}"><x-explore.admin-icon name="edit" /></a>
                        @if($catalog->variant === 'kerajinan')
                            <a href="{{ $rowCatalog->route('edit', ['record' => $record->id]) }}#status" aria-label="Ubah status {{ $record->name }}"><x-explore.admin-icon name="archive" /></a>
                        @endif
                    </div>
                </td>
            </tr>
        @endforeach
    </x-explore.admin-table>

    @if($catalog->variant === 'kerajinan')
        <aside class="es-admin-info"><x-explore.admin-icon name="info" /><div><strong>Etalase Kriya Lokal</strong>
            <p>Direktori ini memuat informasi usaha untuk promosi. Transaksi dilakukan melalui saluran masing-masing usaha.</p></div></aside>
    @endif
@endsection
