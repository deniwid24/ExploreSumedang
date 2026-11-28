@props(['state' => 'unavailable'])

@php
    $message = match ($state) {
        'loading' => 'Bino sedang menyiapkan jawaban.',
        'empty' => 'Belum ada percakapan.',
        'error' => 'Jawaban belum dapat dimuat. Coba lagi dalam beberapa saat.',
        default => 'Layanan percakapan Bino AI belum tersedia.',
    };
@endphp

<p {{ $attributes->class(['es-bino-state', 'es-bino-state--error' => $state === 'error']) }} role="{{ $state === 'error' ? 'alert' : 'status' }}">{{ $message }}</p>
