@props([
    'categories',
    'filters' => [],
    'prefix' => 'wisata',
    'catalogRoute' => 'wisata.index',
    'searchLabel' => 'Nama wisata',
    'searchButton' => 'Cari wisata',
    'searchPlaceholder' => 'Cari nama wisata',
])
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
