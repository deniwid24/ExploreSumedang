@props([
    'categories' => [],
    'compact' => false,
    'fixedCategory' => null,
    'filters' => [],
    'prefix' => 'wisata',
    'catalogRoute' => 'wisata.index',
    'searchLabel' => 'Nama wisata',
    'searchButton' => 'Cari wisata',
    'searchPlaceholder' => 'Cari nama wisata',
])
@if($compact)
    <form method="GET" action="{{ route($catalogRoute) }}" role="search" {{ $attributes->class('es-catalog-search') }}>
        @if($fixedCategory !== null)
            <input type="hidden" name="category" value="{{ $fixedCategory }}">
        @endif
        <div>
            <label for="{{ $prefix }}-q" class="sr-only">{{ $searchLabel }}</label>
            <div class="es-catalog-search__pill">
                <input id="{{ $prefix }}-q" name="q" type="search" maxlength="100" value="{{ $filters['q'] ?? '' }}"
                    placeholder="{{ $searchPlaceholder }}" @error('q') aria-invalid="true" aria-describedby="{{ $prefix }}-q-error" @enderror>
                <x-explore.button type="submit" variant="secondary" icon :aria-label="$searchButton">
                    <span class="es-catalog-icon es-catalog-icon--search" aria-hidden="true"></span>
                </x-explore.button>
            </div>
            @error('q')<p class="es-catalog-search__error" id="{{ $prefix }}-q-error" role="alert">{{ $message }}</p>@enderror
        </div>
        @if(count($categories) > 0)
            <div class="es-catalog-search__filter">
                <label for="{{ $prefix }}-category">Jenis wisata</label>
                <select id="{{ $prefix }}-category" name="category" @error('category') aria-invalid="true" aria-describedby="{{ $prefix }}-category-error" @enderror>
                    <option value="">Semua kategori</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        @error('category')<p class="es-catalog-search__error" id="{{ $prefix }}-category-error" role="alert">{{ $message }}</p>@enderror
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
