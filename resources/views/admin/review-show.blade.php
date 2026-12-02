@extends('layouts.admin')
@section('title', 'Detail Ulasan')
@section('admin-main-class', 'es-admin-operations')

@section('content')
    <x-explore.admin-operations-heading title="Detail Ulasan" :description="($review->destination ?? $review->umkm)->name">
        <a class="es-button es-button--secondary" href="{{ route('admin.reviews.index') }}">Kembali ke daftar</a>
    </x-explore.admin-operations-heading>

    <section class="es-admin-panel es-ops-card es-review-content" aria-labelledby="visitor-review-details">
        <h2 id="visitor-review-details">Ulasan Pengunjung</h2>
        <dl class="es-ops-details">
            <div><dt>Pengunjung</dt><dd>{{ $review->displayLabel() }}</dd></div>
            <div><dt>Rating</dt><dd>{{ $review->rating }} dari 5</dd></div>
            <div><dt>Dikirim</dt><dd>{{ $review->created_at->format('d/m/Y H:i') }}</dd></div>
            <div><dt>Status</dt><dd>{{ \App\Models\VisitorReview::STATUSES[$review->status] }}</dd></div>
        </dl>
        <p class="es-review-text">{{ $review->body ?? 'Pengunjung hanya memberikan rating.' }}</p>
    </section>

    <section class="es-admin-panel es-ops-card es-review-content" aria-labelledby="visitor-review-decision">
        <h2 id="visitor-review-decision">Keputusan Moderasi</h2>
        @if($review->status === 'pending')
            <p>Periksa relevansi, spam, dan informasi pribadi. Nilai rendah yang sah boleh ditayangkan.</p>
            <form method="POST" action="{{ route('admin.reviews.decide', [$review, 'approve']) }}" class="es-ops-form">
                @csrf
                <x-explore.auth-field name="decision_reason" label="Alasan keputusan" control="textarea" rows="3" maxlength="1000"
                    :value="old('decision_reason')" required />
                <x-explore.auth-field name="rejection_basis" label="Dasar penolakan" control="select" placeholder-option="Pilih jika menolak"
                    :options="\App\Models\VisitorReview::REJECTION_BASES" :value="old('rejection_basis')" />
                <div class="es-admin-actions">
                    <x-explore.button type="submit">Setujui</x-explore.button>
                    <x-explore.button type="submit" variant="secondary" :formaction="route('admin.reviews.decide', [$review, 'reject'])">Tolak</x-explore.button>
                </div>
            </form>
        @else
            <dl class="es-ops-details">
                <div><dt>Pemeriksa</dt><dd>{{ $review->reviewer->name }}</dd></div>
                <div><dt>Waktu moderasi</dt><dd>{{ $review->reviewed_at->format('d/m/Y H:i') }}</dd></div>
                <div><dt>Alasan keputusan</dt><dd class="es-review-text">{{ $review->decision_reason }}</dd></div>
            </dl>
        @endif
    </section>
@endsection
