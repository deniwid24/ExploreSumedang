@php
    $dashboardLayout = match (true) {
        request()->routeIs('admin.dashboard') => 'layouts.admin',
        request()->routeIs('mitra.dashboard') => 'layouts.mitra',
        default => 'layouts.public',
    };
@endphp
@extends($dashboardLayout)
@section('title', $heading)

@section('content')
    @if($dashboardLayout === 'layouts.public')
        <div class="explore-container py-10 sm:py-16">
            <section class="rounded-3xl border border-primary/15 bg-white p-6 sm:p-10" aria-labelledby="dashboard-title">
                <h1 id="dashboard-title" class="text-3xl font-semibold tracking-tight text-primary">{{ $heading }}</h1>
                <p class="mt-4 break-words text-ink/75">Selamat datang, {{ auth('web')->user()->name }}.</p>
                @if(! auth('web')->user()->hasVerifiedEmail() && auth('web')->user()->hasPendingPartnerApplication())
                    <p><a href="{{ route('partner-email-verification.show') }}">Verifikasi email pengajuan mitra</a></p>
                @endif
                <a href="{{ route('home') }}" class="mt-6 inline-block text-sm font-semibold text-primary underline underline-offset-4">Kembali ke beranda</a>
            </section>
        </div>
    @else
        <x-explore.card>
            <p>Selamat datang, {{ auth('web')->user()->name }}.</p>
            @if(! auth('web')->user()->hasVerifiedEmail() && auth('web')->user()->hasPendingPartnerApplication())
                <p class="mt-4"><a href="{{ route('partner-email-verification.show') }}">Verifikasi email pengajuan mitra</a></p>
            @endif
            <a href="{{ route('home') }}" class="es-button es-button--secondary mt-4">Kembali ke beranda</a>
        </x-explore.card>
    @endif
@endsection
