@extends('layouts.public')
@section('title', $heading)

@section('content')
    <div class="explore-container py-10 sm:py-16">
        <section class="rounded-3xl border border-primary/15 bg-white p-6 sm:p-10" aria-labelledby="dashboard-title">
            <h1 id="dashboard-title" class="text-3xl font-semibold tracking-tight text-primary">{{ $heading }}</h1>
            <p class="mt-4 break-words text-ink/75">Selamat datang, {{ auth('web')->user()->name }}.</p>
            <a href="{{ route('home') }}" class="mt-6 inline-block text-sm font-semibold text-primary underline underline-offset-4">Kembali ke beranda</a>
        </section>
    </div>
@endsection
