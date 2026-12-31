@props(['record', 'categoryUrl', 'details' => [], 'products' => null])

@php
    $isTourism = $record instanceof \App\Models\Destination;
    $maps = $record->maps_url;
    $whatsapp = $isTourism ? null : $record->whatsapp_url;
    $website = $isTourism ? null : $record->public_website_url;
    $phone = $isTourism ? ($details['phone'] ?? null) : $record->public_phone;
    $dialNumber = $phone && preg_match('/\A\+?[0-9][0-9 ().-]*\z/', $phone) ? preg_replace('/[ ().-]/', '', $phone) : null;
    $email = $isTourism ? (filter_var($details['email'] ?? '', FILTER_VALIDATE_EMAIL) ?: null) : $record->public_email;
    $items = $details['items'] ?? [];
    $facilities = $details['facilities'] ?? [];
    $reviews = $details['reviews'] ?? [];
    $selectedRating = old('rating');
    $rating = $details['rating'] ?? null;
    $reviewCount = $details['reviewCount'] ?? null;
    $mapImage = $details['mapImage'] ?? '';
    $tourismPartner = ! $isTourism && $record->category->slug === 'jasa-wisata';
    $itemTitle = ($tourismPartner || $isTourism) ? ($tourismPartner ? 'Tiket, paket dan wahana' : 'Paket & Wahana') : 'Produk dan menu';
    $descriptionTitle = $isTourism ? 'Tentang '.$record->name : 'Tentang usaha';
    $businessIcon = match ($record->category->slug) {
        'kuliner' => 'kuliner',
        'kerajinan' => 'kerajinan',
        'oleh-oleh' => 'oleh-oleh',
        default => null,
    };
    $hasBusinessInfo = ! $isTourism && (
        filled($record->description)
        || filled($record->summary)
        || filled($record->address)
        || filled($record->public_phone)
        || filled($record->public_email)
        || filled($record->public_website_url)
    );
@endphp

    @if(request()->routeIs('wisata.show', 'umkm.show'))
        <link rel="stylesheet" href="/aksi-detail-mobile-v310-1.css" media="(max-width: 768px)">
    @endif
<article class="es-container es-public-page es-detail">
    <x-explore.media-gallery :images="$record->images" :name="$record->name" :category="$isTourism ? 'wisata' : $record->category->slug" />

    <div class="es-card es-detail__overview">
        <header class="es-detail__heading">
            <span class="es-detail__emblem" aria-hidden="true">
                @if($isTourism)
                    <x-explore.figma-icon name="emblem" detail />
                @elseif($businessIcon)
                    <span class="es-catalog-icon es-catalog-icon--{{ $businessIcon }}"></span>
                @else
                    <x-explore.figma-icon name="category" original />
                @endif
            </span>
            <div>
                <h1>{{ $record->name }}</h1>
                <div class="es-detail__tags">
                    <a class="es-detail__category" href="{{ $categoryUrl }}"><span>{{ $record->category->name }}</span></a>
                    @if($record->is_demo)
                        <x-explore.status-badge tone="warning">Data contoh</x-explore.status-badge>
                    @endif
                </div>
                @if(filled($record->district))
                    <p class="es-detail__row es-public-muted"><x-explore.figma-icon name="district" detail />{{ $record->district }}</p>
                @endif
            </div>
        </header>

        <div class="es-detail__summary">
            <div class="es-detail__row">
                <x-explore.figma-icon name="rating" detail />
                <span>{{ $rating ?? 'Belum ada rating' }}</span>
                @if($reviewCount !== null)<small>({{ $reviewCount }} ulasan)</small>@endif
            </div>
        </div>

        @if($isTourism)
            <div class="es-detail__contacts">
                <p class="es-detail__row es-detail__row--start"><x-explore.figma-icon name="address" detail />
                    <span>{{ filled($record->address) ? $record->address : 'Alamat belum tersedia.' }}</span>
                </p>
                <section aria-label="Kontak pengelola">
                    <p class="es-detail__row"><x-explore.figma-icon name="phone" detail />
                        <span>{{ $phone ?? 'Telepon publik belum tersedia.' }}</span>
                    </p>
                    <p class="es-detail__row"><x-explore.figma-icon name="email" detail />
                        <span>{{ $email ?? 'Email publik belum tersedia.' }}</span>
                    </p>
                    @if(!$phone && !$email)
                        <span class="sr-only">Kontak publik belum tersedia.</span>
                    @endif
                </section>
                <p class="es-detail__row es-detail__price"><x-explore.figma-icon name="ticket" detail />
                    <span>Harga tiket: {{ \App\Http\PublicCatalog::ticketPrice($record->ticket_price) ?? 'Belum tersedia' }}</span>
                </p>
            </div>
        @endif

        @if($isTourism)
            <section class="es-detail__facilities" aria-labelledby="detail-facilities">
                <h2 id="detail-facilities">Fasilitas wisata</h2>
                @if($facilities === [])
                    <p class="es-public-muted">Informasi fasilitas belum tersedia.</p>
                @else
                    <ul class="es-detail__facility-list">
                        @foreach($facilities as $facility)
                            <li class="es-detail__row">
                                @if(in_array($facility['icon'] ?? '', ['parking', 'toilet', 'food', 'prayer', 'pool', 'camp'], true))
                                    <x-explore.figma-icon :name="$facility['icon']" detail />
                                @endif
                                {{ $facility['label'] }}
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif
    </div>

    <section class="es-card es-detail__hours" aria-labelledby="detail-operational-hours">
        <h2 id="detail-operational-hours" class="es-detail__hours-heading">
            <x-explore.figma-icon name="hours" detail />
            <span>Jam Operasional</span>
        </h2>
        <x-explore.opening-hours :hours="$record->opening_hours" />
    </section>

    @if($hasBusinessInfo)
        <section class="es-card es-detail__business-info" aria-labelledby="detail-business-description">
            <h2 id="detail-business-description">Tentang Usaha</h2>
            <p class="es-detail__text">{{ filled($record->description) ? $record->description : 'Deskripsi belum tersedia.' }}</p>
            <div class="es-detail__contacts">
                <p class="es-detail__row es-detail__row--start"><x-explore.figma-icon name="address" detail />
                    <span>{{ filled($record->address) ? $record->address : 'Alamat belum tersedia.' }}</span>
                </p>
                <section aria-label="Kontak usaha">
                    <p class="es-detail__row"><x-explore.figma-icon name="phone" detail />
                        <span>{{ $phone ?? 'Telepon publik belum tersedia.' }}</span>
                    </p>
                    <p class="es-detail__row"><x-explore.figma-icon name="email" detail />
                        <span>{{ $email ?? 'Email publik belum tersedia.' }}</span>
                    </p>
                    @if(!$phone && !$email)
                        <span class="sr-only">Kontak publik belum tersedia.</span>
                    @endif
                    @if($website)
                        <a class="es-reference-link" href="{{ $website }}" target="_blank" rel="noopener noreferrer">Situs usaha</a>
                    @endif
                </section>
            </div>
        </section>
    @endunless

    @if($isTourism)
        <section class="es-detail__guide" aria-labelledby="detail-bino">
            <header>
                <span class="es-detail__guide-avatar"><x-explore.bino-mark :size="32" /></span>
                <div><h2 id="detail-bino">Bino AI</h2><p>Panduan jelajah Sumedang</p></div>
                <span class="es-detail__guide-badge"><x-explore.figma-icon name="bino-bolt" detail />Tips Wisata</span>
            </header>
            <div class="es-detail__guide-copy">
                <p>{{ $details['tip'] ?? 'Tips khusus destinasi belum tersedia.' }}</p>
                @unless(isset($details['tip']))
                    <a class="es-reference-link" href="{{ route('bino-ai.index') }}">Lihat Bino AI <span aria-hidden="true">›</span></a>
                @endunless
            </div>
        </section>
    @endif

    <section class="es-detail__items" aria-labelledby="detail-items">
        <div class="es-detail__section-heading">
            <h2 id="detail-items">{{ $itemTitle }}</h2>
            @if($products?->total())<span class="es-detail__count">{{ $products->total() }} pilihan</span>
            @elseif($items !== [])<span class="es-detail__count">{{ count($items) }} pilihan</span>@endif
        </div>
        @if($products?->isNotEmpty())
            <ul class="es-detail__item-grid">
                @foreach($products as $product)
                    <li class="es-detail__item es-detail__product">
                        @if($product->photo_path)
                            <img src="{{ route('product-image.show', $product) }}" alt="" loading="lazy">
                            @if(filled($product->photo_caption))<p>{{ $product->photo_caption }}</p>@endif
                        @else
                            <x-explore.catalog-placeholder :category="$record->category->slug" />
                        @endif
                        <h3>{{ $product->name }}</h3>
                        @if(filled($product->description))<p>{{ $product->description }}</p>@endif
                        <strong>Rp {{ number_format($product->price_rupiah, 0, ',', '.') }} / {{ $product->unit }}</strong>
                        @unless($product->is_available)<x-explore.status-badge tone="warning">Tidak tersedia</x-explore.status-badge>@endunless
                    </li>
                @endforeach
            </ul>
            <x-explore.admin-pagination :paginator="$products" />
        @elseif($items === [])
            <div class="es-detail__panel es-detail__empty es-public-muted">
                <p>{{ ($tourismPartner || $isTourism) ? 'Informasi paket dan wahana belum tersedia.' : 'Katalog produk dan menu belum tersedia.' }}</p>
                @if($products?->currentPage() > 1 && $products->total() > 0)
                    <a class="es-reference-link" href="{{ $products->url(1) }}">Kembali ke halaman produk pertama</a>
                @endif
            </div>
        @else
            <p class="es-detail__intro">{{ $details['itemsIntro'] ?? '' }}</p>
            <ul class="es-detail__item-grid">
                @foreach($items as $item)
                    <li class="es-detail__item">
                        <div aria-hidden="true"></div><h3>{{ $item['name'] }}</h3>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    @if($isTourism)
    <section class="es-detail__description" aria-labelledby="detail-description">
        <h2 id="detail-description">{{ $descriptionTitle }}</h2>
        <div class="es-detail__panel">
            @if(filled($record->summary) && $record->summary !== $record->description)
                <p class="es-public-muted">{{ $record->summary }}</p>
            @endif
            <p class="es-detail__text">{{ filled($record->description) ? $record->description : 'Deskripsi belum tersedia.' }}</p>
        </div>
    </section>

    <section class="es-detail__location" aria-labelledby="detail-location">
        <div class="es-detail__section-heading">
            <h2 id="detail-location">Lokasi & Navigasi</h2>
            @isset($details['travelTime'])<span class="es-detail__count">{{ $details['travelTime'] }}</span>@endisset
        </div>
        <div class="es-detail__panel es-detail__location-content">
            <div class="es-detail__map">
                @if(preg_match('#\A/(?:[a-z0-9_-]+/)*[a-z0-9_-]+\.(?:webp|png|jpg)\z#i', $mapImage))
                    <img src="{{ $mapImage }}" alt="">
                @endif
                <div class="es-detail__map-label">
                    <span class="es-detail__map-icon"><x-explore.figma-icon name="map-pin" detail /></span>
                    <div><strong>{{ $record->name }}</strong><small>{{ $record->district }}</small></div>
                </div>
            </div>
            <p class="es-detail__row es-detail__row--start"><x-explore.figma-icon name="map-info" detail />
                <span>{{ $details['locationNote'] ?? ($maps ? 'Pratinjau peta belum tersedia. Gunakan tautan rute untuk melihat lokasi.' : 'Koordinat belum tersedia.') }}</span>
            </p>
            @if($maps)
                <a class="es-button es-button--primary es-detail__route" href="{{ $maps }}" target="_blank" rel="noopener noreferrer"
                    aria-label="Lihat di Google Maps"><x-explore.figma-icon name="map-route" detail />Buka Rute di Google Maps</a>
            @else
                <button class="es-button es-button--primary es-detail__route" type="button" disabled><x-explore.figma-icon name="map-route" detail />Rute belum tersedia</button>
            @endif

            <section id="tulis-ulasan" class="es-detail__review-form" aria-labelledby="detail-review-write">
                <header>
                    <h3 id="detail-review-write">Tulis Ulasan Pengalaman</h3>
                    <p id="detail-review-status">Ulasan diperiksa sebelum tampil.</p>
                </header>
                <form method="POST" action="{{ route($isTourism ? 'wisata.reviews.store' : 'umkm.reviews.store', $record->slug) }}" aria-describedby="detail-review-status">
                    @csrf
                    <fieldset aria-describedby="detail-review-rating-help @if($errors->visitorReview->has('rating')) detail-review-rating-error @endif">
                        <legend class="sr-only">Rating pengalaman</legend>
                        <div class="es-detail__stars">
                            @foreach(range(1, 5) as $value)
                                <label>
                                    <input class="sr-only" name="rating" type="radio" value="{{ $value }}" aria-label="{{ $value }} bintang"
                                        @checked(is_scalar($selectedRating) && (string) $selectedRating === (string) $value) required>
                                    <svg width="23.333" height="28.167" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                        <path d="m12 2 3 6.2 6.8 1-4.9 4.8 1.2 6.8-6.1-3.2-6.1 3.2 1.2-6.8-4.9-4.8 6.8-1z"/>
                                    </svg>
                                </label>
                            @endforeach
                            <span id="detail-review-rating-help">Pilih 1–5 bintang</span>
                        </div>
                        @error('rating', 'visitorReview')<x-explore.validation-error id="detail-review-rating-error">{{ $message }}</x-explore.validation-error>@enderror
                    </fieldset>
                    <label for="detail-review-name">Nama samaran (opsional)
                        <input id="detail-review-name" name="display_name" type="text" maxlength="60" autocomplete="off"
                            value="{{ is_string(old('display_name')) ? old('display_name') : '' }}" @if($errors->visitorReview->has('display_name')) aria-invalid="true" aria-describedby="detail-review-name-error" @endif>
                    </label>
                    @error('display_name', 'visitorReview')<x-explore.validation-error id="detail-review-name-error">{{ $message }}</x-explore.validation-error>@enderror
                    <label for="detail-review-comment">Ulasan (opsional)
                        <textarea id="detail-review-comment" name="body" maxlength="2000"
                            aria-describedby="detail-review-privacy @if($errors->visitorReview->has('body')) detail-review-body-error @endif" @if($errors->visitorReview->has('body')) aria-invalid="true" @endif>{{ is_string(old('body')) ? old('body') : '' }}</textarea>
                    </label>
                    <small id="detail-review-privacy">Hindari nama lengkap, alamat, email, dan nomor telepon.</small>
                    @error('body', 'visitorReview')<x-explore.validation-error id="detail-review-body-error">{{ $message }}</x-explore.validation-error>@enderror
                    <div hidden aria-hidden="true"><label>Situs web <input name="website" tabindex="-1" autocomplete="off"></label></div>
                    @error('website', 'visitorReview')<x-explore.validation-error>{{ $message }}</x-explore.validation-error>@enderror
                    <button class="es-button es-button--primary" type="submit"><x-explore.figma-icon name="send" detail />Kirim</button>
                </form>
            </section>
        </div>
    </section>
    @endif

    <section id="ulasan-pengunjung" class="es-detail__reviews" aria-labelledby="detail-reviews">
        <header>
            <div class="es-detail__section-heading">
                <h2 id="detail-reviews">Ulasan Pengunjung</h2>
                @if($reviewCount !== null)<small class="es-public-muted">({{ $reviewCount }})</small>@endif
            </div>
            @if($rating !== null)
                <p class="es-detail__row"><x-explore.figma-icon name="review-summary" detail />{{ $rating }} / 5,0</p>
            @endif
        </header>
        @if(session('review_status'))
            <x-explore.alert tone="success">{{ session('review_status') }}</x-explore.alert>
        @endif
        @if($reviewCount)
            <ul class="es-review-distribution" aria-label="Distribusi bintang">
                @foreach($details['reviewDistribution'] ?? [] as $stars => $count)
                    <li>{{ $stars }} bintang <strong>{{ $count }}</strong></li>
                @endforeach
            </ul>
        @endif
        @forelse($reviews as $review)
            <article class="es-detail__panel es-detail__review">
                <header>
                    <span class="es-detail__review-avatar" aria-hidden="true">{{ $review['initials'] }}</span>
                    <div><h3>{{ $review['name'] }}</h3><small>{{ $review['date'] }}</small></div>
                    <span class="es-detail__review-score" aria-label="{{ $review['score'] }} dari 5 bintang">
                        @for($star = 0; $star < min(5, $review['score']); $star++)
                            <x-explore.figma-icon name="review-score" detail />
                        @endfor
                    </span>
                </header>
                @if(filled($review['comment']))<p>{{ $review['comment'] }}</p>@endif
            </article>
        @empty
            <p class="es-detail__panel es-detail__empty es-public-muted">Belum ada ulasan pengunjung.</p>
        @endforelse
        @if($reviews instanceof \Illuminate\Pagination\Paginator && $reviews->hasPages())
            <nav class="es-review-pages" aria-label="Halaman ulasan">
                @if($reviews->previousPageUrl())<a rel="prev" href="{{ $reviews->previousPageUrl() }}">Ulasan sebelumnya</a>@endif
                @if($reviews->nextPageUrl())<a rel="next" href="{{ $reviews->nextPageUrl() }}">Ulasan selanjutnya</a>@endif
            </nav>
        @endif
    </section>

    <nav class="es-detail__actions" id="aksi-detail" tabindex="-1" aria-label="Aksi kunjungan dan kontak">
        @if($maps)
            <a class="es-button es-button--secondary" href="{{ $maps }}" target="_blank" rel="noopener noreferrer">
                <x-explore.figma-icon name="action-route" detail /><span>Rute Maps</span>
            </a>
        @else
            <button class="es-button es-button--secondary" type="button" disabled><x-explore.figma-icon name="action-route" detail /><span>Rute belum tersedia</span></button>
        @endif
        @if($whatsapp)
            <a class="es-button es-button--primary" href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer">
                <x-explore.figma-icon name="whatsapp" detail /><span>Hubungi via WhatsApp</span>
            </a>
        @elseif($dialNumber)
            <a class="es-button es-button--primary" href="tel:{{ $dialNumber }}"><x-explore.figma-icon name="action-contact" detail /><span>Hubungi Pengelola</span></a>
        @elseif($email)
            <a class="es-button es-button--primary" href="mailto:{{ str_replace('%40', '@', rawurlencode($email)) }}"><x-explore.figma-icon name="action-contact" detail /><span>Hubungi Pengelola</span></a>
        @else
            <button class="es-button es-button--primary" type="button" disabled><x-explore.figma-icon name="action-contact" detail /><span>Kontak belum tersedia</span></button>
        @endif
    </nav>
</article>
