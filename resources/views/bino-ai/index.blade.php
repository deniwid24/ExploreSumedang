@extends('layouts.public-v2')

@section('title', 'Bino AI')
@section('back-url', route('home'))
@section('back-label', 'Kembali ke beranda')

@section('content')
    @php($isPreview = app()->environment(['local', 'testing']))

    <div class="es-container es-public-page es-bino">
        <header class="es-bino__identity">
            <img src="{{ asset('images/bino-ai/mascot.webp') }}" width="72" height="72" alt="">
            <div>
                <h1>Bino AI</h1>
                <p>Panduan jelajah Sumedang</p>
            </div>
        </header>

        <section class="es-card es-section-stack es-bino__chat" aria-labelledby="bino-thread-heading">
            <h2 id="bino-thread-heading">Percakapan</h2>
            <x-explore.bino-state id="bino-status" />

            <div class="es-bino-topics" role="group" aria-label="Contoh pertanyaan">
                @foreach(['Wisata alam', 'Kuliner khas', 'Oleh-oleh', 'Kerajinan lokal'] as $topic)
                    <button class="es-button es-button--secondary" type="button" disabled>{{ $topic }}</button>
                @endforeach
            </div>

            @if($isPreview)
                @include('bino-ai.preview')
            @endif

            <div class="es-bino__recommendations">
                <a class="es-card es-bino__recommendation" href="{{ route('wisata.index') }}">
                    <strong>Jelajahi wisata</strong>
                    <span>Temukan destinasi yang sudah tayang.</span>
                </a>
                <a class="es-card es-bino__recommendation" href="{{ route('kategori.index') }}">
                    <strong>Jelajahi kategori</strong>
                    <span>Cari kuliner, oleh-oleh, dan kerajinan di katalog.</span>
                </a>
            </div>

            <x-explore.bino-composer />
        </section>
    </div>
@endsection
