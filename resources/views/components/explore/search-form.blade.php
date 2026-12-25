@props([
    'categories' => [],
    'categoryLabel' => 'Jenis wisata',
    'compact' => false,
    'filterDisclosure' => false,
    'fixedCategory' => null,
    'filters' => [],
    'filterOptions' => [],
    'prefix' => 'wisata',
    'catalogRoute' => 'wisata.index',
    'productKindLabel' => 'Jenis produk',
    'productLabel' => 'Produk',
    'searchLabel' => 'Nama wisata',
    'searchButton' => 'Cari wisata',
    'searchPlaceholder' => 'Cari nama wisata',
    'originalIcon' => false,
    'catalogSearchIcon' => null,
])
@if($compact)
    @php
        $hasFilterOptions = count($filterOptions['districts'] ?? []) > 0
            || count($filterOptions['tickets'] ?? []) > 0
            || count($filterOptions['productKinds'] ?? []) > 0
            || count($filterOptions['products'] ?? []) > 0
            || count($filterOptions['priceBands'] ?? []) > 0
            || ($filterOptions['priceRange'] ?? null) !== null;
        $hasFilterChoices = $hasFilterOptions || count($categories) > 0;
        $hasFilterPanel = $filterDisclosure || $hasFilterOptions;
        $activeFilters = array_filter($filters, fn ($value, $key) => $key !== 'q'
            && !($key === 'category' && $fixedCategory !== null)
            && $value !== ''
            && $value !== null, ARRAY_FILTER_USE_BOTH);
        $hasActiveFilters = $activeFilters !== [];
        $filterSummaryLabel = $hasActiveFilters && ($filters['category'] ?? '') !== '' && $fixedCategory === null
            ? 'Ubah filter '.lcfirst($categoryLabel).' yang aktif'
            : ($hasActiveFilters ? 'Ubah filter aktif' : 'Buka filter katalog');
        $resetParameters = array_filter([
            'q' => $filters['q'] ?? '',
            'category' => $fixedCategory,
        ], fn ($value) => $value !== '' && $value !== null);
    @endphp
    <form method="GET" action="{{ route($catalogRoute) }}" role="search" {{ $attributes->class(['es-catalog-search', 'es-catalog-search--disclosure' => $hasFilterPanel]) }}>
        @if($fixedCategory !== null)
            <input type="hidden" name="category" value="{{ $fixedCategory }}">
        @endif
        <div>
            <label for="{{ $prefix }}-q" class="sr-only">{{ $searchLabel }}</label>
            <div class="es-catalog-search__pill">
                <input id="{{ $prefix }}-q" name="q" type="search" maxlength="100" value="{{ $filters['q'] ?? '' }}"
                    placeholder="{{ $searchPlaceholder }}" @error('q') aria-invalid="true" aria-describedby="{{ $prefix }}-q-error" @enderror>
                <x-explore.button type="submit" variant="secondary" icon :aria-label="$searchButton">
                    @if($catalogSearchIcon)
                        <img class="es-catalog-search__icon" src="{{ asset('images/kategori/'.$catalogSearchIcon.'.svg') }}" alt="">
                    @elseif($originalIcon)
                        <x-explore.figma-icon name="search" original />
                    @else
                        <span class="es-catalog-icon es-catalog-icon--search" aria-hidden="true"></span>
                    @endif
                    <svg class="es-catalog-search__desktop-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="10.8" cy="10.8" r="6.8"></circle>
                        <path d="m16 16 5 5"></path>
                    </svg>
                </x-explore.button>
            </div>
            @error('q')<p class="es-catalog-search__error" id="{{ $prefix }}-q-error" role="alert">{{ $message }}</p>@enderror
        </div>
        @if($hasFilterPanel)
            <details @class(['es-catalog-search__disclosure', 'es-catalog-search__disclosure--filtered' => $hasActiveFilters])
                @if($errors->hasAny(['category', 'district', 'ticket', 'product_kind', 'product', 'price_band', 'price_min', 'price_max'])) open @endif>
                <summary class="es-button es-button--secondary es-button--icon" aria-label="{{ $filterSummaryLabel }}">
                    <svg class="es-catalog-search__filter-mobile-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 6h16l-6 7v4l-4 2v-6Z"/>
                    </svg>
                    <span class="es-catalog-search__filter-label" aria-hidden="true">Filter</span>
                    <svg class="es-catalog-search__filter-desktop-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m7 10 5 5 5-5"></path>
                    </svg>
                </summary>
            <div class="es-catalog-search__filter">
                @unless($hasFilterChoices)
                    <p class="es-catalog-search__filter-empty" role="status">Belum ada opsi filter yang tersedia untuk kategori ini.</p>
                @endunless
                <div class="es-catalog-search__filter-grid">
                    @if(count($categories) > 0)
                        <div class="es-catalog-search__filter-field">
                            <label for="{{ $prefix }}-category">{{ $categoryLabel }}</label>
                            <select id="{{ $prefix }}-category" name="category" @error('category') aria-invalid="true" aria-describedby="{{ $prefix }}-category-error" @enderror>
                                <option value="">Semua kategori</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @error('category')<p class="es-catalog-search__error" id="{{ $prefix }}-category-error" role="alert">{{ $message }}</p>@enderror
                        </div>
                    @endif
                    @if(count($filterOptions['districts'] ?? []) > 0)
                        <div class="es-catalog-search__filter-field">
                            <label for="{{ $prefix }}-district">Lokasi / kecamatan</label>
                            <select id="{{ $prefix }}-district" name="district" @error('district') aria-invalid="true" aria-describedby="{{ $prefix }}-district-error" @enderror>
                                <option value="">Semua lokasi</option>
                                @foreach($filterOptions['districts'] as $district)
                                    <option value="{{ $district }}" @selected(($filters['district'] ?? '') === $district)>{{ $district }}</option>
                                @endforeach
                            </select>
                            @error('district')<p class="es-catalog-search__error" id="{{ $prefix }}-district-error" role="alert">{{ $message }}</p>@enderror
                        </div>
                    @endif
                    @if(count($filterOptions['tickets'] ?? []) > 0)
                        <div class="es-catalog-search__filter-field">
                            <label for="{{ $prefix }}-ticket">Harga tiket</label>
                            <select id="{{ $prefix }}-ticket" name="ticket" @error('ticket') aria-invalid="true" aria-describedby="{{ $prefix }}-ticket-error" @enderror>
                                <option value="">Semua harga tiket</option>
                                @foreach($filterOptions['tickets'] as $ticket)
                                    <option value="{{ $ticket['value'] }}" @selected(($filters['ticket'] ?? '') === $ticket['value'])>{{ $ticket['label'] }}</option>
                                @endforeach
                            </select>
                            @error('ticket')<p class="es-catalog-search__error" id="{{ $prefix }}-ticket-error" role="alert">{{ $message }}</p>@enderror
                        </div>
                    @endif
                    @if(count($filterOptions['productKinds'] ?? []) > 0)
                        <div class="es-catalog-search__filter-field">
                            <label for="{{ $prefix }}-product-kind">{{ $productKindLabel }}</label>
                            <select id="{{ $prefix }}-product-kind" name="product_kind" @error('product_kind') aria-invalid="true" aria-describedby="{{ $prefix }}-product-kind-error" @enderror>
                                <option value="">Semua jenis</option>
                                @foreach($filterOptions['productKinds'] as $kind)
                                    <option value="{{ $kind['value'] }}" @selected(($filters['product_kind'] ?? '') === $kind['value'])>{{ $kind['label'] }}</option>
                                @endforeach
                            </select>
                            @error('product_kind')<p class="es-catalog-search__error" id="{{ $prefix }}-product-kind-error" role="alert">{{ $message }}</p>@enderror
                        </div>
                    @endif
                    @if(count($filterOptions['products'] ?? []) > 0)
                        <div class="es-catalog-search__filter-field">
                            <label for="{{ $prefix }}-product">{{ $productLabel }}</label>
                            <select id="{{ $prefix }}-product" name="product" @error('product') aria-invalid="true" aria-describedby="{{ $prefix }}-product-error" @enderror>
                                <option value="">Semua produk</option>
                                @foreach($filterOptions['products'] as $product)
                                    <option value="{{ $product }}" @selected(($filters['product'] ?? '') === $product)>{{ $product }}</option>
                                @endforeach
                            </select>
                            @error('product')<p class="es-catalog-search__error" id="{{ $prefix }}-product-error" role="alert">{{ $message }}</p>@enderror
                        </div>
                    @endif
                    @if(count($filterOptions['priceBands'] ?? []) > 0)
                        <div class="es-catalog-search__filter-field">
                            <label for="{{ $prefix }}-price-band">Rentang harga</label>
                            <select id="{{ $prefix }}-price-band" name="price_band" @error('price_band') aria-invalid="true" aria-describedby="{{ $prefix }}-price-band-error" @enderror>
                                <option value="">Semua rentang harga</option>
                                @foreach($filterOptions['priceBands'] as $priceBand)
                                    <option value="{{ $priceBand['value'] }}" @selected(($filters['price_band'] ?? '') === $priceBand['value'])>{{ $priceBand['label'] }}</option>
                                @endforeach
                            </select>
                            @error('price_band')<p class="es-catalog-search__error" id="{{ $prefix }}-price-band-error" role="alert">{{ $message }}</p>@enderror
                        </div>
                    @elseif(($filterOptions['priceRange'] ?? null) !== null)
                        <fieldset class="es-catalog-search__filter-field es-catalog-search__price-range">
                            <legend>Rentang harga produk</legend>
                            <div>
                                <label for="{{ $prefix }}-price-min">Dari (Rp)</label>
                                <input id="{{ $prefix }}-price-min" name="price_min" type="number" min="{{ $filterOptions['priceRange']['min'] }}" max="{{ $filterOptions['priceRange']['max'] }}" step="1" value="{{ $filters['price_min'] ?? '' }}" @error('price_min') aria-invalid="true" aria-describedby="{{ $prefix }}-price-min-error" @enderror>
                            </div>
                            <div>
                                <label for="{{ $prefix }}-price-max">Sampai (Rp)</label>
                                <input id="{{ $prefix }}-price-max" name="price_max" type="number" min="{{ $filterOptions['priceRange']['min'] }}" max="{{ $filterOptions['priceRange']['max'] }}" step="1" value="{{ $filters['price_max'] ?? '' }}" @error('price_max') aria-invalid="true" aria-describedby="{{ $prefix }}-price-max-error" @enderror>
                            </div>
                            @error('price_min')<p class="es-catalog-search__error" id="{{ $prefix }}-price-min-error" role="alert">{{ $message }}</p>@enderror
                            @error('price_max')<p class="es-catalog-search__error" id="{{ $prefix }}-price-max-error" role="alert">{{ $message }}</p>@enderror
                        </fieldset>
                    @endif
                </div>
                <div class="es-catalog-search__filter-actions">
                    <a href="{{ route($catalogRoute, $resetParameters) }}">Reset Filter</a>
                    <x-explore.button type="submit" variant="primary" :disabled="!$hasFilterChoices">Terapkan Filter</x-explore.button>
                </div>
            </div>
            </details>
        @endif
        @error('page')<p class="es-catalog-search__error" role="alert">{{ $message }}</p>@enderror
    </form>
@else
<form method="GET" action="{{ route($catalogRoute) }}" class="grid gap-4 md:grid-cols-[2fr_1fr_auto]" role="search" {{ $attributes->merge(['aria-label' => 'Pencarian wisata']) }}>
    <div>
        <label for="{{ $prefix }}-q" class="mb-2 block text-xs font-semibold">{{ $searchLabel }}</label>
        <input id="{{ $prefix }}-q" name="q" type="search" maxlength="100" value="{{ $filters['q'] ?? '' }}" placeholder="{{ $searchPlaceholder }}" class="w-full rounded-xl border border-primary/20 bg-background px-4 py-3 text-sm placeholder:text-ink/55" @error('q') aria-invalid="true" @enderror>
        @error('q')<p class="mt-2 text-xs text-red-700">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="{{ $prefix }}-category" class="mb-2 block text-xs font-semibold">Kategori</label>
        <select id="{{ $prefix }}-category" name="category" class="w-full rounded-xl border border-primary/20 bg-background px-4 py-3 text-sm" @error('category') aria-invalid="true" @enderror>
            <option value="">Semua kategori</option>
            @foreach($categories as $category)<option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name }}</option>@endforeach
        </select>
        @error('category')<p class="mt-2 text-xs text-red-700">{{ $message }}</p>@enderror
    </div>
    <button type="submit" class="self-end rounded-xl bg-primary px-8 py-3 text-sm font-semibold text-white transition-colors hover:bg-ink">{{ $searchButton }} <span class="ml-3" aria-hidden="true">↗</span></button>
</form>
@endif
