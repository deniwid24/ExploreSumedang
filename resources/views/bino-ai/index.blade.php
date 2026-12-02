@extends('layouts.public-v2')

@section('title', 'Bino AI')

@section('content')
    @php
        $isPreview = app()->environment(['local', 'testing']);
        $prompts = [
            ['food', 'Tahu Renyah Legendaris', 'tahu'],
            ['nature', 'Wisata Alam Citengah', 'Citengah'],
            ['craft', 'Sentra Anyaman Bambu', 'anyaman'],
            ['souvenir', 'Oleh-Oleh Khas', 'oleh-oleh'],
        ];
    @endphp

    <div @class(['es-container es-public-page es-bino', 'es-bino--preview' => $isPreview])>
        <header class="es-card es-bino__identity">
            <img src="{{ asset('images/bino-ai/mascot.webp') }}" width="48" height="48" alt="">
            <div class="es-bino__intro">
                <div class="es-bino__title">
                    <h1>Bino AI</h1>
                    <span class="es-bino__badge">Belum tersedia</span>
                </div>
                <p>Pemandu Wisata &amp; UMKM</p>
            </div>
            <button class="es-button es-button--icon es-bino__reset" type="button" disabled
                aria-label="Reset percakapan" aria-describedby="bino-status">
                <img src="{{ asset('images/bino-v2/reset.svg') }}" alt="">
            </button>
        </header>

        <nav class="es-bino-topics" aria-label="Pencarian cepat di katalog">
            @foreach($prompts as [$icon, $label, $query])
                <a href="{{ route('kategori.index', ['q' => $query]) }}">
                    <img src="{{ asset('images/bino-v2/'.$icon.'.svg') }}" alt="">{{ $label }}
                </a>
            @endforeach
        </nav>

        <div class="es-bino__content">
            <section class="es-bino__chat" aria-labelledby="bino-thread-heading">
                <h2 id="bino-thread-heading" class="sr-only">Percakapan</h2>
                <x-explore.bino-state id="bino-status" />

                @if($isPreview)
                    @include('bino-ai.preview')
                @endif
            </section>

            <section class="es-bino__recommendations" aria-labelledby="bino-recommendations">
                <h2 id="bino-recommendations">Pilihan dari katalog</h2>
                <div class="es-bino__cards">
                    <x-explore.bino-recommendation :card="$destination" />
                    <x-explore.bino-recommendation :card="$culinary" culinary />
                </div>
            </section>

            <aside class="es-bino__tip" aria-labelledby="bino-tip">
                <img src="{{ asset('images/bino-v2/tip.svg') }}" alt="">
                <div>
                    <h2 id="bino-tip">Tips Bino</h2>
                    <p>Periksa jam operasional, tiket, dan rute pada halaman detail sebelum berkunjung.</p>
                </div>
            </aside>

            <section class="es-bino__follow-up" aria-labelledby="bino-follow-up">
                <h2 id="bino-follow-up"><img src="{{ asset('images/bino-v2/follow-up.svg') }}" alt=""> Pertanyaan lanjutan</h2>
                <a href="{{ route('wisata.index') }}">Di mana saya bisa melihat lokasi wisata?</a>
                <a href="{{ route('kategori.index', ['q' => 'kuliner']) }}">Apa saja pilihan kuliner lokal?</a>
            </section>
        </div>
        <p class="es-bino__credit">ExploreSumedang · Proyek independen kelompok mahasiswa.</p>
    </div>
@endsection

@section('public-footer')
    <footer class="es-bino-footer" id="tentang">
        <div class="es-container">
            <x-explore.bino-composer />
        </div>
    </footer>
@endsection
