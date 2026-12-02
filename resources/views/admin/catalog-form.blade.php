@extends('layouts.admin')
@section('title', ($record->exists ? 'Edit ' : 'Tambah ').$catalog->label())

@section('content')
    <div class="es-admin-heading">
        <div>
            <x-explore.breadcrumb :items="[['label' => $catalog->title(), 'href' => $catalog->route('index')], ['label' => $record->exists ? 'Edit' : 'Tambah']]" />
            <h1>{{ $record->exists ? 'Edit' : 'Tambah' }} {{ $catalog->label() }}</h1>
        </div>
        <a class="es-button es-button--secondary" href="{{ $record->exists ? $catalog->route('show', ['record' => $record->id]) : $catalog->route('index') }}">Kembali</a>
    </div>

    @if($errors->any())
        <x-explore.alert tone="danger">Periksa kembali kolom yang ditandai.</x-explore.alert>
    @endif
    @if($categories->isEmpty())
        <x-explore.alert tone="warning">Buat kategori yang sesuai sebelum menyimpan data. <a href="{{ route('admin.categories.index') }}">Kelola kategori</a></x-explore.alert>
    @endif

    <form class="es-admin-editor" method="POST" enctype="multipart/form-data"
        action="{{ $record->exists ? $catalog->route('update', ['record' => $record->id]) : $catalog->route('store') }}">
        @csrf
        @if($record->exists)@method('PATCH')@endif
        <section class="es-admin-panel">
            <h2>Informasi {{ $catalog->label() }}</h2>
            <div class="es-admin-form-grid">
                <x-explore.auth-field name="name" label="Nama" :value="old('name', $record->name)" maxlength="150" required />
                <x-explore.auth-field name="slug" label="Slug URL" :value="old('slug', $record->slug)" maxlength="180" hint="Huruf kecil, angka, dan tanda hubung." required />
                <x-explore.auth-field name="category_id" label="Kategori" control="select" :options="$categories->mapWithKeys(fn ($category) => [$category->id => $category->name.($category->is_active ? '' : ' (Nonaktif)')])->all()"
                    :value="old('category_id', $record->category_id ?? ($catalog->variant ? $categories->first()?->id : null))" placeholder-option="Pilih kategori" required />
                <x-explore.auth-field name="status" label="Status publikasi" control="select" :options="\App\Http\AdminCatalog::STATUSES"
                    :value="old('status', $record->status)" hint="Data terbit memerlukan kategori yang aktif." required />
            </div>
            <x-explore.auth-field name="summary" label="Ringkasan" :value="old('summary', $record->summary)" maxlength="300" />
            <x-explore.auth-field name="description" label="Deskripsi" control="textarea" :value="old('description', $record->description)" maxlength="10000" required />
            @if($catalog->destination)
                <x-explore.auth-field name="ticket_price" label="Harga tiket (Rp)" inputmode="decimal" :value="old('ticket_price', $record->ticket_price)" hint="Masukkan 0 untuk gratis. Kosongkan jika harga belum tersedia." />
            @else
                <div class="es-admin-form-grid">
                    <x-explore.auth-field name="contact_phone" label="Nomor kontak publik" type="tel" :value="old('contact_phone', $record->contact_phone)" maxlength="25" />
                    <x-explore.auth-field name="website_url" label="Situs web publik" type="url" :value="old('website_url', $record->website_url)" maxlength="2048" />
                </div>
            @endif
        </section>

        <section class="es-admin-panel">
            <h2>Alamat dan lokasi</h2>
            <x-explore.auth-field name="address" label="Alamat" control="textarea" :value="old('address', $record->address)" maxlength="2000" required />
            <div class="es-admin-form-grid">
                <x-explore.auth-field name="district" label="Kecamatan" :value="old('district', $record->district)" maxlength="100" required />
                <x-explore.auth-field name="latitude" label="Lintang" inputmode="decimal" :value="old('latitude', $record->latitude)" />
                <x-explore.auth-field name="longitude" label="Bujur" inputmode="decimal" :value="old('longitude', $record->longitude)" />
            </div>
            <p>Isi lintang dan bujur bersamaan jika tersedia.</p>
        </section>

        <section class="es-admin-panel">
            <h2>Jam operasional</h2>
            <div class="es-admin-form-grid">
                @foreach(\App\Http\AdminCatalog::DAYS as $day => $label)
                    @php
                        $dayHours = $record->opening_hours[$day] ?? null;
                        $hoursText = match (true) {
                            is_string($dayHours) => $dayHours,
                            is_array($dayHours) && isset($dayHours['open'], $dayHours['close']) && is_string($dayHours['open']) && is_string($dayHours['close']) => $dayHours['open'].'–'.$dayHours['close'],
                            is_array($dayHours) && array_is_list($dayHours) && count($dayHours) === 2 && is_string($dayHours[0]) && is_string($dayHours[1]) => implode('–', $dayHours),
                            default => null,
                        };
                    @endphp
                    <x-explore.auth-field :name="'opening_hours['.$day.']'" :id="'hours-'.$day" :label="$label" :error-key="'opening_hours.'.$day"
                        :value="old('opening_hours.'.$day, $hoursText)" maxlength="120" placeholder="08:00–17:00 atau Tutup" />
                @endforeach
            </div>
        </section>

        <section class="es-admin-panel">
            <h2>Tambah Foto</h2>
            <div class="es-admin-form-grid" data-admin-upload>
                <x-explore.auth-field name="photo" label="Pilih foto" type="file" accept="image/jpeg,image/png,image/webp" hint="JPG, PNG, atau WebP. Maksimal 4 MB dan 6000 × 6000 piksel." />
                <x-explore.auth-field name="photo_alt" label="Deskripsi foto" :value="old('photo_alt')" maxlength="255" />
                <img class="es-admin-upload-preview" alt="Pratinjau foto yang dipilih" hidden>
            </div>
        </section>
        <div class="es-admin-actions">
            <x-explore.button type="submit" :disabled="$categories->isEmpty()">Simpan Data</x-explore.button>
            <a class="es-button es-button--secondary" href="{{ $catalog->route('index') }}">Batal</a>
        </div>
    </form>

    @if($record->exists && $record->images->isNotEmpty())
        <section class="es-admin-panel">
            <h2>Foto Tersimpan</h2>
            <div class="es-admin-gallery">
                @foreach($record->images as $photo)
                    @php($url = $photo->isManagedUpload() ? $catalog->route('photo', ['record' => $record->id, 'image' => $photo->id]) : $photo->public_url)
                    <article>
                        @if($url)<img src="{{ $url }}" alt="{{ $photo->alt_text ?? '' }}" width="160" height="120">@else<p>Foto tidak tersedia.</p>@endif
                        <x-explore.admin-confirm :id="'delete-photo-'.$photo->id" :action="$catalog->route('photo.destroy', ['record' => $record->id, 'image' => $photo->id])"
                            label="Lepas foto" message="Foto ini akan dilepas dari galeri." />
                    </article>
                @endforeach
            </div>
        </section>
    @endif
@endsection
