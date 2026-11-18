@extends('layouts.public')

@section('title', 'PNSEAFOOD Tanjungsari')
@section('public-header', '')
@section('public-footer', '')

@push('page-styles')
    @vite('resources/css/explore-kuliner-detail.css')
@endpush

@section('content')
    @php
        $maps = $business->maps_url;
        $whatsapp = $business->whatsapp_url;
        $gallery = $business->images->filter(fn ($image) => $image->public_url !== null);
        $cover = $gallery->first();
    @endphp

    @if($isPreview)
    @php
        $photo = static fn (string $name): string => 'data:image/webp;base64,'.base64_encode(file_get_contents(resource_path('images/seafood-detail/preview/'.$name.'.webp')));
        $fixtureAddress = 'Alamat belum tersedia';
        $fixtureMapAddress = 'Alamat peta belum tersedia';
        $menu = [
            ['gurame', 'Gurame Bakar Bumbu Rujak', 'Bumbu rempah pedas manis meresap ke serat daging.', 'Rp 65.000', 'Best Seller', 'green'],
            ['udang', 'Udang Windu Bakar Madu', 'Udang laut jumbo berlumur madu alami Pasundan.', 'Rp 55.000', 'Favorit', 'gold'],
            ['cumi', 'Cumi Goreng Tepung Crispy', 'Cumi segar empuk berselimut tepung renyah +', 'Rp 40.000', null, null],
            ['kepiting', 'Kepiting Saus Padang', 'Kepiting daging padat berbalut kuah saus rempah', 'Rp 85.000', 'Pedas', 'orange'],
            ['nasi-liwet', 'Paket Nasi Liwet Kastrol', 'Nasi liwet wangi komplit cumi asin, tempe tahu &…', 'Rp 45.000', 'Komplit', 'green'],
            ['es-kelapa', 'Es Kelapa Gula Aren', 'Air kelapa muda segar murni disajikan dengan gula aren…', 'Rp 15.000', null, null],
        ];
        $facilities = ['wifi' => 'WiFi Gratis', 'parkir' => 'Parkir Luas', 'musholla' => 'Musholla', 'lesehan' => 'Lesehan Asri', 'anak' => 'Ramah Anak'];
        $reviews = [
            ['01', 'Pengunjung Contoh 1', 'Contoh ulasan', 'Seafoodnya enak pokonya makyusss, bumbu meresap sampai ke dalam dan ikannya sangat segar! Sambal terasinya juara pisan.', 'gray', ['review-gurame', 'review-hidangan']],
            ['02', 'Pengunjung Contoh 2', 'Contoh ulasan', 'Tempatnya nyaman buat kumpul keluarga setelah jalan-jalan dari kawasan Tanjungsari. Pelayanan ramah cepat! Anak-anak suka cumi goreng tepungnya yang renyah.', 'green', []],
            ['03', 'Pengunjung Contoh 3', 'Contoh ulasan', 'Porsi mantap harga ramah kantong. Recommended banget sambal bakar dan cumi goreng tepungnya, beneran nagih makyusss!', 'gold', []],
        ];
    @endphp
    @endif

    <article class="seafood-detail{{ $isPreview ? '' : ' seafood-detail--live' }}" aria-label="{{ $isPreview ? 'Pratinjau desain Figma halaman 34' : $business->name }}">
        <header class="seafood-detail__header">
            <a class="seafood-round-control seafood-back" href="{{ route('umkm.index', ['category' => $business->category->slug]) }}" aria-label="Kembali ke katalog Kuliner">
                <i class="seafood-icon seafood-icon--back" aria-hidden="true"></i>
            </a>
            <div class="relative">
                <p class="seafood-detail__title">Kuliner Tanjungsari</p>
                <x-explore.desktop-navigation :compact="true" class="absolute top-1/2 right-full mr-4 -translate-y-1/2 xl:mr-6" />
            </div>
            <div class="seafood-header-actions">
                <button class="seafood-round-control" type="button" disabled aria-label="Berbagi belum tersedia"><i class="seafood-icon seafood-icon--share" aria-hidden="true"></i></button>
                <button class="seafood-round-control" type="button" disabled aria-label="Favorit belum tersedia"><i class="seafood-icon seafood-icon--heart" aria-hidden="true"></i></button>
            </div>
        </header>

        @if($isPreview || $cover)
        <figure class="seafood-hero">
            @if($isPreview)
            <img class="seafood-hero__image" src="{{ $photo('hero') }}" width="512" height="279" alt="Gurame bakar dengan nasi dan lalapan">
            <figcaption class="seafood-hero__badge"><i class="seafood-icon seafood-icon--star" aria-hidden="true"></i>Pratinjau Kuliner Sumedang</figcaption>
            <span class="seafood-hero__count"><i class="seafood-icon seafood-icon--gallery" aria-hidden="true"></i>1 / 1 Foto</span>
            @else
            <img class="seafood-hero__image" src="{{ $cover->public_url }}" width="1200" height="675" alt="{{ $cover->alt_text ?: $business->name }}">
            @endif
        </figure>
        @endif

        <div class="seafood-detail__content">
            <section class="seafood-panel seafood-profile" aria-labelledby="seafood-business-name">
                <div class="seafood-profile__header">
                    @if($isPreview)<div class="seafood-profile__logo"><img src="{{ $photo('logo') }}" width="66" height="33" alt="ExploreSumedang"></div>@endif
                    <div class="seafood-profile__identity">
                        <div class="seafood-profile__name">
                            <h1 id="seafood-business-name">{{ $business->name }}</h1>
                            @if($isPreview)<span class="seafood-open">Buka</span>@endif
                        </div>
                        <p class="seafood-profile__district">- {{ $business->district }}, Sumedang</p>
                        @if($isPreview)
                            <p class="seafood-profile__rating" aria-label="Contoh rating 5 dari 5, 50 ulasan contoh"><i class="seafood-icon seafood-icon--star" aria-hidden="true"></i><strong>5.0</strong> <span>(50 ulasan contoh)</span></p>
                            <p class="seafood-profile__hours"><i class="seafood-icon seafood-icon--clock" aria-hidden="true"></i>Mulai dari 07.00 Pagi - 15.00 Sore</p>
                        @elseif($business->opening_hours)
                            <x-explore.opening-hours :hours="$business->opening_hours" />
                        @endif
                    </div>
                </div>
                <address class="seafood-profile__contact">
                    <div class="seafood-contact-row">
                        <span class="seafood-contact-icon"><i class="seafood-icon seafood-icon--pin" aria-hidden="true"></i></span>
                        <p>{{ $isPreview && ! $maps ? $fixtureAddress : $business->address }}</p>
                    </div>
                    @if($isPreview || $business->contact_phone)
                    <div class="seafood-contact-row seafood-contact-row--phone">
                        <span class="seafood-contact-icon"><i class="seafood-icon seafood-icon--phone" aria-hidden="true"></i></span>
                        <p>{{ $isPreview && ! $business->contact_phone ? 'Nomor telepon belum tersedia' : $business->contact_phone }}</p>
                        <x-explore.seafood-action :href="$whatsapp" label="Hubungi WA" class="seafood-whatsapp" />
                    </div>
                    @endif
                    @if($isPreview)
                    <div class="seafood-contact-row seafood-contact-row--email">
                        <span class="seafood-contact-icon"><i class="seafood-icon seafood-icon--email" aria-hidden="true"></i></span>
                        <p>Email publik belum tersedia</p>
                    </div>
                    @elseif($business->public_website_url)
                        <a href="{{ $business->public_website_url }}" target="_blank" rel="noopener noreferrer">Situs usaha</a>
                    @endif
                </address>
                @if($isPreview)
                <p class="seafood-profile__summary"><img src="{{ $photo('kilau') }}" width="12" height="12" alt=""> Ikan laut segar pilihan dengan daging putih yang lembut, tebal, dan padat. Kaya akan protein tinggi dan asam lemak omega-3.</p>
                <ul class="seafood-facilities" aria-label="Contoh fasilitas di desain">
                    @foreach($facilities as $icon => $label)
                        <li><img src="{{ $photo($icon) }}" width="11" height="11" alt="">{{ $label }}</li>
                    @endforeach
                </ul>
                @elseif($business->summary)
                    <p class="seafood-profile__summary">{{ $business->summary }}</p>
                @endif
            </section>

            @if($isPreview)
            <section class="seafood-tip" aria-label="Contoh rekomendasi Bino AI pada desain">
                <span class="seafood-tip__icon" aria-hidden="true">AI</span>
                <div>
                    <h2>REKOMENDASI BINO AI <span>Tips Rasa</span></h2>
                    <p>"Waktu terbaik berkunjung: pukul <strong>11:30 WIB</strong> saat ikan bakar baru selesai dipanggang dan aroma bumbu rujak masih mengepul segar!"</p>
                </div>
            </section>

            <section class="seafood-menu" aria-labelledby="seafood-menu-title">
                <div class="seafood-menu__header">
                    <div>
                        <h2 id="seafood-menu-title">Menu &amp; Produk Unggulan Toko</h2>
                        <p>Pilihan favorit pengunjung khas PNSEAFOOD</p>
                    </div>
                    <span class="seafood-menu__count">{{ count($menu) }} Menu</span>
                </div>
                <div class="seafood-menu-grid">
                    @foreach($menu as [$image, $name, $description, $price, $badge, $tone])
                        <article class="seafood-menu-card">
                            <div class="seafood-menu-card__photo">
                                <img src="{{ $photo($image) }}" width="411" height="224" alt="{{ $name }}" loading="lazy">
                                @if($badge)<span class="seafood-menu-card__badge seafood-menu-card__badge--{{ $tone }}">{{ $badge }}</span>@endif
                            </div>
                            <h3>{{ $name }}</h3>
                            <p>{{ $description }}</p>
                            <div class="seafood-menu-card__footer">
                                <strong>{{ $price }}</strong>
                                <button type="button" disabled aria-label="Tambah {{ $name }} belum tersedia"><i class="seafood-icon seafood-icon--add" aria-hidden="true"></i></button>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>

            @endif
            <section class="seafood-panel seafood-about" aria-labelledby="seafood-about-title">
                <h2 id="seafood-about-title">Tentang PNSEAFOOD Tanjungsari</h2>
                @if($isPreview)
                <p>PNSEAFOOD merupakan rumah makan spesialis hidangan laut segar pilihan yang dipadukan dengan bumbu rempah khas Sunda Priangan. Menyediakan ikan laut segar berkualitas dengan daging lembut dan padat, diolah dadakan dengan resep bumbu rujak pedas manis serta sambal terasi teruji kelezatannya sejak 2018. Suasana sejuk khas kaki bukit Tanjungsari sangat cocok untuk bersantap bersama rekan maupun keluarga besar.</p>
                <div class="seafood-about__attributes">
                    <span><i class="seafood-icon seafood-icon--check" aria-hidden="true"></i>Contoh informasi menu</span>
                    <span>Sumedang Berkelanjutan</span>
                </div>
                @else
                    <p>{{ $business->description }}</p>
                @endif
            </section>

            <section class="seafood-panel seafood-location" aria-labelledby="seafood-location-title">
                <div class="seafood-location__header">
                    <h2 id="seafood-location-title">Lokasi &amp; Navigasi Rute</h2>
                    @if($isPreview)<span>5 Menit Tol Pamulihan</span>@endif
                </div>
                @if($isPreview)
                <img class="seafood-location__map" src="data:image/svg+xml;base64,{{ base64_encode(file_get_contents(resource_path('images/seafood-detail/preview/map.svg'))) }}" width="326" height="146" alt="Ilustrasi peta skematis dari desain Figma" loading="lazy">
                <p class="seafood-location__address">{{ $maps ? $business->address : $fixtureMapAddress }}</p>
                <p class="seafood-location__directions"><strong>Petunjuk Jalan:</strong> Hanya 5 menit berkendara keluar dari Gerbang Tol Pamulihan / Cisumdawu, berada tepat di seberang arena Lapangan Pacuan Kuda Tanjungsari.</p>
                @else
                    <p class="seafood-location__address">{{ $business->address }}</p>
                @endif
                <x-explore.seafood-action :href="$maps" label="Buka Rute di Google Maps" icon="map" class="seafood-map-action" />
            </section>

            @if($isPreview)
            <section class="seafood-reviews" aria-labelledby="seafood-reviews-title">
                <div class="seafood-reviews__header">
                    <h2 id="seafood-reviews-title">Ulasan (50)</h2>
                    <p><i class="seafood-icon seafood-icon--star" aria-hidden="true"></i><strong>5.0</strong> / 5.0</p>
                </div>
                <fieldset class="seafood-review-form" disabled>
                    <legend class="sr-only">Formulir ulasan belum tersedia</legend>
                    <label class="seafood-review-form__name">Nama <input type="text" placeholder="Ketik nama Anda..." disabled></label>
                    <div class="seafood-review-form__body">
                        <textarea aria-label="Catatan ulasan pengalaman" placeholder="Catatan ulasan pengalaman Anda di sini..." disabled></textarea>
                        <div class="seafood-review-form__actions">
                            <span class="seafood-stars" aria-label="Contoh penilaian lima bintang">
                                @for($star = 0; $star < 5; $star++)<i class="seafood-icon seafood-icon--star" aria-hidden="true"></i>@endfor
                            </span>
                            <button type="button" disabled>Kirim</button>
                        </div>
                    </div>
                </fieldset>
                <div class="seafood-review-list">
                    @foreach($reviews as [$initials, $name, $meta, $review, $tone, $photos])
                        <article class="seafood-review-card">
                            <div class="seafood-review-card__header">
                                <span class="seafood-review-card__avatar seafood-review-card__avatar--{{ $tone }}" aria-hidden="true">{{ $initials }}</span>
                                <div>
                                    <h3>{{ $name }}</h3>
                                    <p>{{ $meta }}</p>
                                </div>
                                <span class="seafood-stars" aria-label="5 dari 5 bintang">
                                    @for($star = 0; $star < 5; $star++)<i class="seafood-icon seafood-icon--star" aria-hidden="true"></i>@endfor
                                </span>
                            </div>
                            <p class="seafood-review-card__text">{{ $review }}</p>
                            @if($photos)
                                <div class="seafood-review-card__photos">
                                    @foreach($photos as $image)
                                        <img src="{{ $photo($image) }}" width="198" height="108" alt="Contoh foto hidangan dari ulasan" loading="lazy">
                                    @endforeach
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
            @endif
        </div>

        <footer class="seafood-action-bar" aria-label="Aksi detail usaha">
            <x-explore.seafood-action :href="$maps" label="Rute Maps" icon="pin" class="seafood-action-bar__maps" />
            <x-explore.seafood-action :href="$whatsapp" label="Hubungi Pengelola" icon="contact" class="seafood-action-bar__contact" />
        </footer>
    </article>
@endsection
