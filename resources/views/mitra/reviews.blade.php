@extends('layouts.mitra')
@section('title', 'Review Masuk')
@section('partner-header', 'reviews')
@section('partner-main-class', 'es-partner-reviews')

@section('content')
    <x-explore.partner-heading title="Review Masuk" description="Lihat ulasan dari pengunjung usaha Anda." />
    <x-explore.partner-business-select :$businesses :$business :destination="route('mitra.reviews.index')" />
    <section class="es-partner-card es-partner-rating" aria-label="Ringkasan rating">
        <div class="es-partner-rating__average">
            <strong aria-hidden="true">—</strong>
            <p>Rating belum tersedia</p>
        </div>
        <ul aria-label="Distribusi bintang belum tersedia">
            @foreach(range(5, 1) as $rating)
                <li><span>{{ $rating }}</span><span class="es-partner-rating__track" aria-hidden="true"></span><span aria-hidden="true">—</span></li>
            @endforeach
        </ul>
    </section>
    <div class="es-partner-chips es-partner-review-filters" aria-label="Filter review belum tersedia">
        <button type="button" disabled>Semua</button>
        @foreach(range(5, 1) as $rating)
            <button type="button" disabled>{{ $rating }} Bintang</button>
        @endforeach
    </div>
    <div class="es-partner-card es-partner-empty">
        <h2>Ulasan belum tersedia</h2>
        <p>Daftar dan tanggapan ulasan akan tersedia setelah fitur rating dan ulasan aktif.</p>
    </div>
@endsection
