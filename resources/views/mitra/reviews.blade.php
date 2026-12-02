@extends('layouts.mitra')
@section('title', 'Review Masuk')
@section('partner-header', 'reviews')
@section('partner-main-class', 'es-partner-reviews')

@section('content')
    <x-explore.partner-heading title="Review Masuk" description="Lihat ulasan dari pengunjung usaha Anda." />
    <x-explore.partner-business-select :$businesses :$business :destination="route('mitra.reviews.index')" />
    <section class="es-partner-card es-partner-rating" aria-label="Ringkasan rating">
        <div class="es-partner-rating__average">
            <strong>{{ \App\Http\VisitorReviews::label($summary['average']) ?? '—' }}</strong>
            <p>{{ $summary['count'] ? $summary['count'].' ulasan' : 'Belum ada rating' }}</p>
        </div>
        <ul aria-label="Distribusi bintang">
            @foreach($summary['distribution'] as $stars => $count)
                <li><span aria-label="{{ $stars }} bintang">{{ $stars }}</span>
                    <progress class="es-partner-rating__track" value="{{ $count }}" max="{{ max(1, $summary['count']) }}" aria-hidden="true"></progress>
                    <span>{{ $count }}</span>
                </li>
            @endforeach
        </ul>
    </section>
    @if($business)
        <nav class="es-partner-chips es-partner-review-filters" aria-label="Filter bintang">
            @foreach(['' => 'Semua', 5 => '5 Bintang', 4 => '4 Bintang', 3 => '3 Bintang', 2 => '2 Bintang', 1 => '1 Bintang'] as $stars => $label)
                <a href="{{ route('mitra.reviews.index', array_filter(['usaha' => $business->getKey(), 'rating' => $stars])) }}"
                    @if($rating === (string) $stars) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <section class="es-partner-review-list" aria-label="Ulasan disetujui">
            @forelse($reviews as $review)
                <x-explore.partner-review :$review />
            @empty
                <div class="es-partner-card es-partner-empty">
                    <h2>{{ $rating === '' ? 'Belum ada ulasan yang disetujui' : 'Tidak ada ulasan dengan rating ini' }}</h2>
                </div>
            @endforelse
        </section>
        @if($reviews->hasPages())<x-explore.admin-pagination :paginator="$reviews" />@endif
    @else
        <div class="es-partner-card es-partner-empty"><h2>Belum ada usaha yang ditetapkan untuk akun ini.</h2></div>
    @endif
@endsection
