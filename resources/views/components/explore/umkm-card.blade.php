@props(['business'])

@php($cover = $business->images->first(fn ($image) => $image->public_url !== null))

<article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-primary/10 bg-white transition-shadow hover:shadow-lg hover:shadow-primary/5">
    <div class="relative overflow-hidden">
        @if($cover)
            <img src="{{ $cover->public_url }}" alt="{{ $cover->alt_text ?: $business->name }}" width="640" height="400" loading="lazy" class="aspect-[16/10] w-full object-cover transition-transform duration-300 group-hover:scale-105">
        @else
            <x-explore.craft class="aspect-[16/10] w-full object-cover" />
            <span class="demo-label absolute bottom-4 right-4">Ilustrasi pengganti</span>
        @endif
        @if($business->is_demo)
            <span class="demo-label absolute left-4 top-4">Data contoh</span>
        @endif
    </div>
    <div class="flex flex-1 flex-col p-6">
        <p class="text-xs font-medium text-primary">{{ $business->category->name }}</p>
        <h3 class="mt-2 break-words text-xl font-semibold leading-snug">{{ $business->name }}</h3>
        <p class="mt-3 flex-1 break-words text-sm leading-7 text-ink/65">{{ $business->district }}</p>
        <p class="text-sm text-ink/65">
            @if($business->approved_rating !== null)
                {{ \App\Http\VisitorReviews::label((float) $business->approved_rating) }} ({{ $business->approved_reviews_count }} ulasan)
            @else
                Belum ada rating
            @endif
        </p>
        <div class="mt-5 border-t border-primary/10 pt-4">
            <a href="{{ route('umkm.show', $business->slug) }}" class="inline-flex items-center gap-2 rounded-full bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-ink" aria-label="Lihat detail {{ $business->name }}">Lihat detail <span aria-hidden="true">↗</span></a>
        </div>
    </div>
</article>
