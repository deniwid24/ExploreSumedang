@extends('layouts.public-v2')

@section('title', 'Bino AI')

@section('content')
    @php($isPreview = app()->environment(['local', 'testing']))

    <div class="es-container es-public-page es-bino">
        <header class="es-card es-bino__identity">
            <img src="{{ asset('images/bino-ai/mascot.webp') }}" width="72" height="72" alt="">
            <div class="es-bino__intro">
                <h1>Bino AI</h1>
                <p>Pemandu Wisata dan UMKM Sumedang</p>
            </div>
        </header>

        <section class="es-section-stack es-bino__chat" aria-labelledby="bino-thread-heading">
            <h2 id="bino-thread-heading" class="sr-only">Percakapan</h2>
            <div class="es-bino-topics" role="group" aria-label="Contoh pertanyaan">
                @foreach(['Wisata alam', 'Kuliner khas', 'Oleh-oleh', 'Kerajinan lokal'] as $topic)
                    <button class="es-button es-button--secondary" type="button" disabled>{{ $topic }}</button>
                @endforeach
            </div>

            <x-explore.bino-state id="bino-status" />

            @if($isPreview)
                @include('bino-ai.preview')
            @endif

            <div class="es-bino__recommendations">
                <a class="es-card es-bino__recommendation" href="{{ route('wisata.index') }}">
                    <x-explore.figma-icon name="home" />
                    <strong>Jelajahi wisata</strong>
                    <span>Temukan destinasi yang sudah tayang.</span>
                </a>
                <a class="es-card es-bino__recommendation" href="{{ route('kategori.index') }}">
                    <x-explore.figma-icon name="category" />
                    <strong>Jelajahi kategori</strong>
                    <span>Cari kuliner, oleh-oleh, dan kerajinan di katalog.</span>
                </a>
            </div>

            <x-explore.bino-composer />
        </section>
    </div>
@endsection
