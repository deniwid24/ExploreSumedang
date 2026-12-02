@extends('layouts.admin')
@section('title', 'Rating & Ulasan')
@section('admin-main-class', 'es-admin-operations es-ops-reviews')

@section('content')
    <x-explore.admin-operations-heading title="Rating & Ulasan" description="Pantau rating dan tinjau ulasan pengunjung Explore Sumedang.">
        <a class="es-button es-button--primary" href="{{ route('admin.reviews.index', ['status' => 'pending']) }}">Antrean Moderasi</a>
    </x-explore.admin-operations-heading>

    <div class="es-admin-stat-grid es-ops-stats">
        <x-explore.admin-stat label="Total Ulasan" :value="$totals['total']" icon="ops-review-total" :hint="$totals['approved'].' disetujui'" />
        <x-explore.admin-stat label="Rating Rata-rata" :value="\App\Http\VisitorReviews::label($totals['average']) ?? '—'" icon="ops-rating" tone="gold" hint="Dari ulasan yang disetujui" />
        <x-explore.admin-stat label="Antrean Moderasi" :value="$totals['pending']" icon="ops-moderation" hint="Menunggu pemeriksaan" />
        <x-explore.admin-stat label="Ulasan Ditolak" :value="$totals['rejected']" icon="ops-hidden-review" tone="gold" />
    </div>

    <x-explore.admin-operations-note heading="Kebijakan Netralitas Moderasi" icon="shield">
        Tinjau pengalaman yang dibagikan, relevansi isi, dan privasi pengunjung. Rating rendah saja bukan alasan penolakan.
    </x-explore.admin-operations-note>

    <form method="GET" action="{{ route('admin.reviews.index') }}" class="es-admin-filter" aria-label="Filter ulasan">
        <div class="es-admin-filter__fields">
            <label class="es-admin-search"><span class="sr-only">Cari ulasan</span><x-explore.admin-icon name="search" /><input type="search" name="q" value="{{ $filters['q'] }}" maxlength="150" placeholder="Cari ulasan…"></label>
            <x-explore.admin-select name="rating" label="Rating" :value="$filters['rating']" :options="[5 => '5 bintang', 4 => '4 bintang', 3 => '3 bintang', 2 => '2 bintang', 1 => '1 bintang']" prompt="Semua rating" />
            <x-explore.admin-select name="type" label="Jenis target" :value="$filters['type']" :options="\App\Models\VisitorReview::TARGETS" prompt="Semua target" />
            <x-explore.admin-select name="status" label="Status moderasi" :value="$filters['status']" :options="\App\Models\VisitorReview::STATUSES" prompt="Semua status" />
        </div>
        <x-explore.button type="submit">Terapkan</x-explore.button>
    </form>

    <section class="es-ops-list" aria-labelledby="es-reviews-heading">
        <h2 id="es-reviews-heading">Daftar Ulasan Pengunjung</h2>
        <div class="es-admin-table-scroll" tabindex="0" role="region" aria-labelledby="es-reviews-heading">
            <table class="es-admin-table">
                <thead><tr>@foreach(['Pengunjung', 'Tempat & Usaha', 'Rating & Ulasan', 'Tanggal', 'Status', 'Aksi'] as $column)<th scope="col">{{ $column }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach($reviews as $review)
                        <tr>
                            <td>{{ $review->displayLabel() }}</td>
                            <td>{{ ($review->destination ?? $review->umkm)->name }}<small>{{ $review->destination_id ? 'Wisata' : 'UMKM' }}</small></td>
                            <td>{{ $review->rating }} / 5 @if($review->body)<small>{{ \Illuminate\Support\Str::limit($review->body, 90) }}</small>@endif</td>
                            <td>{{ $review->created_at->format('d/m/Y') }}</td>
                            <td><x-explore.status-badge :tone="match($review->status) { 'approved' => 'success', 'rejected' => 'danger', default => 'warning' }">{{ \App\Models\VisitorReview::STATUSES[$review->status] }}</x-explore.status-badge></td>
                            <td>
                                @php($actionLabel = $review->status === 'pending' ? 'Periksa' : 'Detail')
                                <a href="{{ route('admin.reviews.show', $review) }}" aria-label="{{ $actionLabel }} ulasan {{ $review->id }}">{{ $actionLabel }}</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($reviews->isEmpty())
            <x-explore.admin-empty :label="$totals['total'] === 0 ? 'Belum ada ulasan yang dikirim.' : 'Tidak ada ulasan yang cocok dengan filter.'" />
        @else
            <x-explore.admin-pagination :paginator="$reviews" />
        @endif
    </section>
@endsection
