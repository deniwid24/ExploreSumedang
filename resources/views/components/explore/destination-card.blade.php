@props(['destination'])
@php($cover = $destination->images->first(fn ($image) => $image->public_url !== null))
<article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-primary/10 bg-white transition-shadow hover:shadow-lg hover:shadow-primary/5">
    <a href="{{ route('wisata.show', $destination->slug) }}" class="relative block overflow-hidden" tabindex="-1" aria-hidden="true">
        @if($cover)
            <img src="{{ $cover->public_url }}" alt="" width="640" height="400" loading="lazy" class="aspect-[16/10] w-full object-cover transition-transform duration-300 group-hover:scale-105">
        @else
            <x-explore.landscape class="aspect-[16/10] w-full object-cover" />
            <span class="demo-label absolute bottom-4 right-4">Ilustrasi pengganti</span>
        @endif
        @if($destination->is_demo)<span class="demo-label absolute left-4 top-4">Data contoh</span>@endif
    </a>
    <div class="flex flex-1 flex-col p-6">
        <p class="text-xs font-medium text-primary">{{ $destination->category->name }}</p>
        <h3 class="mt-2 text-xl font-semibold leading-snug"><a href="{{ route('wisata.show', $destination->slug) }}" class="decoration-secondary underline-offset-4 hover:underline">{{ $destination->name }}</a></h3>
        <p class="mt-3 flex-1 text-sm leading-7 text-ink/65">{{ \Illuminate\Support\Str::limit($destination->summary ?: $destination->description, 140) }}</p>
        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-primary/10 pt-4 text-xs">
            <span class="text-ink/65">
                @if($destination->ticket_price === null)
                    Informasi tiket belum tersedia
                @elseif((float) $destination->ticket_price === 0.0)
                    Gratis
                @else
                    Rp {{ number_format((float) $destination->ticket_price, str_ends_with($destination->ticket_price, '.00') ? 0 : 2, ',', '.') }}
                @endif
            </span>
            <span class="font-semibold text-primary" aria-hidden="true">Jelajahi ↗</span>
        </div>
    </div>
</article>
