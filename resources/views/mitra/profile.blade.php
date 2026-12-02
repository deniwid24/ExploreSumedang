@extends('layouts.mitra')
@section('title', 'Kelola Profil Usaha')
@section('partner-header', 'profile')
@section('partner-main-class', 'es-partner-profile')

@section('content')
    <x-explore.partner-business-select :$businesses :$business :destination="route('mitra.profile.edit')" />
    @if($business)
        @php
            $cover = $business->images->first();
            $choices = $categories->all();
            $choices[$business->category_id] ??= $business->category->name;
        @endphp
        <form class="es-partner-profile__form" action="{{ route('mitra.profile.update', $business) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PATCH')
            <section class="es-partner-profile__upload" data-admin-upload>
                <h2 class="es-partner-eyebrow">Foto Sampul Usaha</h2>
                <label class="es-partner-cover-input" for="photo">
                    <x-explore.partner-photo :image="$cover" :$business placeholder="photo-profile">
                        <span>{{ $cover ? 'Ganti atau tambah foto' : 'Pilih foto sampul' }}</span>
                        <img class="es-admin-upload-preview" alt="Pratinjau foto terpilih" hidden>
                    </x-explore.partner-photo>
                    <span class="es-partner-cover-input__camera"><x-explore.partner-icon name="camera-profile" /></span>
                </label>
                <input id="photo" class="es-partner-file" type="file" name="photo" accept="image/jpeg,image/png,image/webp" aria-describedby="business-photo-rules">
                <div class="es-partner-photo-meta">
                    <small id="business-photo-rules">JPG, PNG, atau WebP hingga 4 MB.</small>
                    <label><input type="checkbox" name="make_cover" value="1" checked> Jadikan sampul</label>
                </div>
                @error('photo')<x-explore.validation-error>{{ $message }}</x-explore.validation-error>@enderror
            </section>
            <x-explore.auth-field name="name" label="Nama Usaha" :value="old('name', $business->name)" maxlength="150" required />
            <x-explore.auth-field name="category_id" label="Kategori" control="select" :options="$choices"
                :value="old('category_id', $business->category_id)" :disabled="$business->status !== 'draft'"
                :hint="$business->status !== 'draft' ? 'Kategori usaha terbit atau arsip dikelola admin.' : null" />
            <fieldset class="es-partner-fieldset es-partner-hours">
                <legend><x-explore.partner-icon name="clock" />Jam Operasional</legend>
                @php($firstDay = array_key_first($days))
                <x-explore.auth-field :name="'opening_hours['.$firstDay.']'" id="hours-first" :label="$days[$firstDay]" maxlength="120"
                    :value="old('opening_hours.'.$firstDay, \App\Http\AdminCatalog::openingHoursText($business->opening_hours[$firstDay] ?? null))" :error-key="'opening_hours.'.$firstDay" />
                <details @if($errors->has('opening_hours.*')) open @endif>
                    <summary>Atur hari lain</summary>
                    <div class="es-partner-hours__week">
                        @foreach(array_slice($days, 1, null, true) as $day => $label)
                            <x-explore.auth-field :name="'opening_hours['.$day.']'" :id="'hours-'.$day" :$label maxlength="120"
                                :value="old('opening_hours.'.$day, \App\Http\AdminCatalog::openingHoursText($business->opening_hours[$day] ?? null))" :error-key="'opening_hours.'.$day" />
                        @endforeach
                    </div>
                </details>
            </fieldset>
            <div class="es-partner-description-field">
                <x-explore.partner-icon name="description" />
                <x-explore.auth-field name="description" label="Deskripsi Usaha" control="textarea" rows="3" maxlength="10000"
                    :value="old('description', $business->description)" required />
            </div>
            <fieldset class="es-partner-fieldset">
                <legend><x-explore.partner-icon name="location" />Lokasi</legend>
                <x-explore.auth-field name="address" label="Alamat" :value="old('address', $business->address)" maxlength="2000" required />
                <x-explore.auth-field name="district" label="Kecamatan" :value="old('district', $business->district)" maxlength="100" required />
                <div class="es-partner-coordinates">
                    <x-explore.auth-field name="latitude" label="Lintang" inputmode="decimal" :value="old('latitude', $business->latitude)" />
                    <x-explore.auth-field name="longitude" label="Bujur" inputmode="decimal" :value="old('longitude', $business->longitude)" />
                </div>
            </fieldset>
            <fieldset class="es-partner-fieldset">
                <legend><x-explore.partner-icon name="phone" />Kontak bisnis publik</legend>
                <div class="es-partner-card es-partner-contact">
                    <x-explore.auth-field name="contact_phone" type="tel" label="Telepon atau WhatsApp publik" maxlength="25" autocomplete="tel"
                        :value="old('contact_phone', $business->contact_phone)" :leading-icon="asset('images/partner-v2/phone.svg')" />
                    <x-explore.auth-field name="contact_email" type="email" label="Email bisnis publik" maxlength="255"
                        :value="old('contact_email', $business->contact_email)" :leading-icon="asset('images/partner-v2/email.svg')" />
                    <p>Isi hanya kontak bisnis yang boleh tampil di katalog publik.</p>
                </div>
            </fieldset>
            <x-explore.button type="submit" class="es-partner-save">Simpan Perubahan</x-explore.button>
        </form>

        @if($business->images->isNotEmpty())
            <section class="es-partner-gallery" aria-label="Galeri usaha">
                <h2>Galeri Usaha</h2>
                <ul>
                    @foreach($business->images as $photo)
                        <li class="es-partner-card">
                            <x-explore.partner-photo :image="$photo" :$business />
                            <div class="es-partner-gallery__actions">
                                @if($loop->first)
                                    <span class="es-partner-small">Sampul utama</span>
                                @else
                                    <form method="POST" action="{{ route('mitra.profile.photo.cover', [$business, $photo]) }}">
                                        @csrf
                                        <x-explore.button type="submit" variant="secondary">Jadikan sampul</x-explore.button>
                                    </form>
                                @endif
                                <x-explore.admin-confirm :id="'photo-delete-'.$photo->getKey()" :action="route('mitra.profile.photo.destroy', [$business, $photo])"
                                    label="Hapus foto" message="Foto akan dilepas dari galeri usaha." />
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    @else
        <div class="es-partner-card es-partner-empty">Belum ada usaha yang ditetapkan untuk akun ini.</div>
    @endif
@endsection
