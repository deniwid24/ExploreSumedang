@props([
    'filtered' => false,
    'catalogRoute' => 'wisata.index',
    'filteredTitle' => 'Wisata tidak ditemukan',
    'emptyTitle' => 'Belum ada wisata yang dipublikasikan',
    'filteredMessage' => 'Coba nama lain atau ubah kategori untuk menjelajahi pilihan wisata.',
    'emptyMessage' => 'Cerita perjalanan sedang disiapkan. Kunjungi kembali halaman ini untuk melihat destinasi yang tersedia.',
])
<div class="rounded-2xl border border-dashed border-primary/25 bg-white px-6 py-14 text-center">
    <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-primary/10 text-2xl text-primary" aria-hidden="true">⌕</span>
    <h3 class="mt-5 text-xl font-semibold">{{ $filtered ? $filteredTitle : $emptyTitle }}</h3>
    <p class="mx-auto mt-3 max-w-md text-sm leading-7 text-ink/65">{{ $filtered ? $filteredMessage : $emptyMessage }}</p>
    @if($filtered)<a href="{{ route($catalogRoute) }}" class="mt-6 inline-flex rounded-full bg-primary px-5 py-3 text-sm font-semibold text-white hover:bg-ink">Reset pencarian</a>@endif
</div>
