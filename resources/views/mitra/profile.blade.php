@extends('layouts.mitra')
@section('title', 'Kelola Profil Usaha')
@section('partner-header', 'profile')
@section('partner-main-class', 'es-partner-profile')

@section('content')
    <x-explore.partner-business-select :$businesses :$business :destination="route('mitra.profile.edit')" />
    @if($business)
        <section class="es-partner-profile-card es-partner-cover-card" aria-labelledby="partner-cover-title">
            <h2 id="partner-cover-title">Foto Sampul Usaha</h2>
            <div class="es-partner-cover-layout">
                <form action="{{ route('mitra.profile.photo.store', $business) }}" method="POST"
                    enctype="multipart/form-data" class="es-partner-cover-dropzone" data-partner-cover-dropzone>
                    @csrf
                    <input class="es-partner-file" id="partner-cover-photo" name="photo" type="file"
                        accept="image/jpeg,image/png,image/webp" data-partner-cover-input>
                    <label for="partner-cover-photo" class="es-partner-cover-dropzone__label">
                        <span class="es-partner-cover-dropzone__icon" aria-hidden="true">
                            <x-explore.partner-icon name="camera-profile" />
                        </span>
                        <strong data-partner-cover-label>{{ $business->images->isEmpty() ? 'Tambah Upload' : 'Tambah Foto' }}</strong>
                        <small>Klik atau seret foto ke sini</small>
                    </label>
                    <input type="hidden" name="make_cover" value="{{ $business->images->isEmpty() ? '1' : '0' }}">
                    <small class="es-partner-cover-dropzone__rules">JPG, JPEG, PNG, atau WebP. Maksimal 4 MB per foto.</small>
                </form>

                @if($business->images->isNotEmpty())
                    <div class="es-partner-cover-carousel" data-partner-gallery-carousel>
                        <div class="es-partner-cover-carousel__top">
                            <span data-partner-carousel-indicator>1 dari {{ $business->images->count() }}</span>
                            <div>
                                <button type="button" class="es-partner-carousel-icon" data-partner-gallery-prev aria-label="Foto sebelumnya" title="Foto sebelumnya">‹</button>
                                <button type="button" class="es-partner-carousel-icon" data-partner-gallery-next aria-label="Foto berikutnya" title="Foto berikutnya">›</button>
                            </div>
                        </div>
                        <ul class="es-partner-cover-carousel__track" data-partner-gallery-track>
                            @foreach($business->images as $photo)
                                <li class="es-partner-cover-carousel__item" data-partner-gallery-item>
                                    <x-explore.partner-photo :image="$photo" :$business placeholder="photo-dashboard" />
                                    @if($loop->first)
                                        <span class="es-partner-cover-badge">Sampul Utama</span>
                                    @endif
                                    <div class="es-partner-cover-actions">
                                        @unless($loop->first)
                                            <form action="{{ route('mitra.profile.photo.cover', [$business, $photo]) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="es-partner-cover-action" title="Jadikan sampul utama" aria-label="Jadikan sampul utama">★</button>
                                            </form>
                                        @endunless
                                        <form action="{{ route('mitra.profile.photo.destroy', [$business, $photo]) }}" method="POST"
                                            data-confirm-delete="Foto ini akan dihapus dari galeri usaha.">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="es-partner-cover-action" title="Hapus foto" aria-label="Hapus foto">×</button>
                                        </form>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    <div class="es-partner-cover-empty" aria-label="Belum ada foto sampul">
                        <x-explore.partner-icon name="camera-profile" />
                        <span>Belum ada foto sampul</span>
                    </div>
                @endif
            </div>
            @error('photo')<x-explore.validation-error>{{ $message }}</x-explore.validation-error>@enderror
        </section>

        <form class="es-partner-profile__form" action="{{ route('mitra.profile.update', $business) }}" method="POST">
            @csrf
            @method('PATCH')

            <section class="es-partner-profile-card" aria-labelledby="partner-information-title">
                <h2 id="partner-information-title">Informasi Usaha</h2>
                <x-explore.auth-field name="name" label="Nama Usaha" :value="old('name', $business->name)" maxlength="150" required />
                <x-explore.auth-field id="category_display" label="Kategori" :value="$business->category->name" readonly disabled tabindex="-1" aria-readonly="true"
                    hint="Kategori usaha terbit atau arsip dikelola admin." />
                <x-explore.auth-field name="description" label="Deskripsi Usaha" control="textarea" rows="4" maxlength="10000"
                    :value="old('description', $business->description)" required />
            </section>

            <section class="es-partner-profile-card" aria-labelledby="partner-hours-title">
                <h2 id="partner-hours-title">Jam Operasional</h2>
                <p class="es-partner-card-description">Atur jam buka, jam tutup, atau tandai hari tutup.</p>
                <div class="es-partner-hours-grid">
                    <div class="es-partner-hours-header" aria-hidden="true">
                        <span>Hari</span>
                        <span>Tutup</span>
                        <span>Jam buka</span>
                        <span>Jam tutup</span>
                    </div>
                    @foreach($days as $day => $label)
                        @php
                            $schedule = \App\Http\AdminCatalog::normalizeOpeningHours($business->opening_hours)[$day] ?? null;
                            $closed = is_array($schedule) && ($schedule['closed'] ?? false) === true;
                            if (is_array(old('opening_hours'))) {
                                $closed = filter_var(old('opening_hours.'.$day.'.closed', false), FILTER_VALIDATE_BOOLEAN);
                            }
                            $open = is_array($schedule) ? ($schedule['open'] ?? null) : null;
                            $close = is_array($schedule) ? ($schedule['close'] ?? null) : null;
                        @endphp
                        <div class="es-partner-hours-row">
                            <strong>{{ $label }}</strong>
                            <label class="es-partner-hours-closed">
                                <input id="hours-{{ $day }}-closed" type="checkbox" name="opening_hours[{{ $day }}][closed]" value="1"
                                    @checked($closed) data-partner-hours-closed>
                                <span>Tutup</span>
                            </label>
                            <label><span>Jam buka</span>
                                <input id="hours-{{ $day }}-open" type="time" name="opening_hours[{{ $day }}][open]"
                                    value="{{ old('opening_hours.'.$day.'.open', $open) }}" @disabled($closed)>
                            </label>
                            <label><span>Jam tutup</span>
                                <input id="hours-{{ $day }}-close" type="time" name="opening_hours[{{ $day }}][close]"
                                    value="{{ old('opening_hours.'.$day.'.close', $close) }}" @disabled($closed)>
                            </label>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="es-partner-profile-card" aria-labelledby="partner-location-title">
                <h2 id="partner-location-title">Tentukan Lokasi Usaha</h2>
                <div class="es-partner-location-search">
                    <label for="partner-location-search">Cari alamat atau nama lokasi</label>
                    <div>
                        <input id="partner-location-search" type="search" placeholder="Contoh: Jalan Raya Tanjungsari, Sumedang">
                        <button type="button" data-partner-location-search>Cari Lokasi</button>
                    </div>
                </div>
                <button class="es-button es-button--secondary" type="button" data-partner-geolocation>
                    <x-explore.partner-icon name="location" />Gunakan lokasi perangkat
                </button>
                <x-explore.auth-field name="address" label="Alamat Usaha" :value="old('address', $business->address)" maxlength="2000" required />
                <x-explore.auth-field name="district" label="Kecamatan" :value="old('district', $business->district)" maxlength="100" required />
                <div class="es-partner-coordinates">
                    <x-explore.auth-field name="latitude" label="Lintang" inputmode="decimal" :value="old('latitude', $business->latitude)" readonly />
                    <x-explore.auth-field name="longitude" label="Bujur" inputmode="decimal" :value="old('longitude', $business->longitude)" readonly />
                </div>
                <p class="es-partner-location-status" data-partner-location-status aria-live="polite">Koordinat dapat diisi menggunakan lokasi perangkat.</p>
            </section>

            <section class="es-partner-profile-card es-partner-public-contact" aria-labelledby="partner-contact-title">
                <h2 id="partner-contact-title">Kontak Bisnis Publik</h2>
                <p class="es-partner-card-description">Kontak yang boleh ditampilkan pada katalog publik.</p>
                <div class="es-partner-contact-grid">
                    <div class="es-partner-contact-field">
                        <label for="contact_phone">Telepon atau WhatsApp</label>
                        <div class="es-partner-contact-input">
                            <img src="{{ asset('images/partner-v2/phone.svg') }}" alt="" aria-hidden="true">
                            <input id="contact_phone" name="contact_phone" type="tel" maxlength="25" autocomplete="tel"
                                value="{{ old('contact_phone', $business->contact_phone) }}">
                        </div>
                    </div>
                    <div class="es-partner-contact-field">
                        <label for="contact_email">Email Bisnis</label>
                        <div class="es-partner-contact-input">
                            <img src="{{ asset('images/partner-v2/email.svg') }}" alt="" aria-hidden="true">
                            <input id="contact_email" name="contact_email" type="email" maxlength="255"
                                value="{{ old('contact_email', $business->contact_email) }}">
                        </div>
                    </div>
                </div>
            </section>
            <x-explore.button type="submit" class="es-partner-save">Simpan Perubahan</x-explore.button>
        </form>
    @else
        <div class="es-partner-card es-partner-empty">Belum ada usaha yang ditetapkan untuk akun ini.</div>
    @endif
@endsection
