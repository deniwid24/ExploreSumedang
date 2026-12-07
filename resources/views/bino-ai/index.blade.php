@extends('layouts.public-v2')

@section('title', 'Bino AI')

@section('content')
    <div @class(['es-container es-public-page es-bino', 'es-bino--preview' => $isPreview]) data-bino>
        <header class="es-card es-bino__identity">
            <img src="{{ asset('images/bino-ai/mascot.webp') }}" width="48" height="48" alt="">
            <div class="es-bino__intro">
                <div class="es-bino__title">
                    <h1>Bino AI</h1>
                    <span class="es-bino__badge">{{ $providerEnabled ? 'Gemini dikonfigurasi' : 'Katalog lokal' }}</span>
                </div>
                <p>Pemandu Wisata &amp; UMKM</p>
            </div>
            <button class="es-button es-button--icon es-bino__reset" type="button" data-bino-reset
                aria-label="Reset percakapan" aria-describedby="bino-status">
                <img src="{{ asset('images/bino-v2/reset.svg') }}" alt="">
            </button>
        </header>

        <nav class="es-bino-topics" aria-label="Pertanyaan cepat">
            @foreach($prompts as [$icon, $label, $query])
                <a href="{{ route('kategori.index', ['q' => $query]) }}" data-bino-prompt="{{ match ($icon) {
                    'food' => 'Cari kuliner tahu', 'nature' => 'Cari wisata di Citengah',
                    'craft' => 'Cari kerajinan anyaman', default => 'Rekomendasi oleh-oleh',
                } }}">
                    <img src="{{ asset('images/bino-v2/'.$icon.'.svg') }}" alt="">{{ $label }}
                </a>
            @endforeach
        </nav>

        <div class="es-bino__content">
            <section class="es-bino__chat" aria-labelledby="bino-thread-heading">
                <h2 id="bino-thread-heading" class="sr-only">Percakapan</h2>
                <p id="bino-status" class="es-bino-state" role="status" data-bino-status>
                    {{ $providerEnabled ? 'Pilihan katalog dan konteks hasil olahan pesan diproses oleh Google Gemini, penyedia AI pihak ketiga. Hindari informasi pribadi.' : 'Layanan Gemini belum aktif. Anda tetap dapat mencari di katalog lokal.' }}
                </p>

                @if($isPreview)
                    @include('bino-ai.preview')
                @else
                    <x-explore.bino-message>
                        <p>Saya Bino. Mau mencari wisata, kuliner, oleh-oleh, atau kerajinan? Sebutkan kecamatan atau anggaran jika ada.</p>
                    </x-explore.bino-message>
                @endif
                <div class="es-bino__starters" data-bino-starters>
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
                        <div data-bino-follow-ups>
                            <a href="{{ route('wisata.index') }}" data-bino-prompt="Rekomendasi lokasi wisata">Di mana saya bisa melihat lokasi wisata?</a>
                            <a href="{{ route('kategori.index', ['q' => 'kuliner']) }}" data-bino-prompt="Rekomendasi kuliner lokal">Apa saja pilihan kuliner lokal?</a>
                        </div>
                    </section>
                </div>
                <div class="es-bino-thread" role="log" aria-label="Pesan terbaru" data-bino-thread></div>
                <p class="es-bino-state" data-bino-pending aria-hidden="true" hidden>Bino sedang menyiapkan jawaban…</p>
            </section>
        </div>
        <p class="es-bino__credit">ExploreSumedang · Proyek independen kelompok mahasiswa.</p>
        <template data-bino-assistant>
            <x-explore.bino-message>
                <x-slot:attachments>
                    <section class="es-bino__recommendations" aria-label="Pilihan dari katalog">
                        <h3>Pilihan dari katalog</h3>
                        <div class="es-bino__cards" data-bino-cards></div>
                    </section>
                    <section class="es-bino__follow-up" aria-label="Pertanyaan lanjutan">
                        <h3><img src="{{ asset('images/bino-v2/follow-up.svg') }}" alt=""> Pertanyaan lanjutan</h3>
                        <div data-bino-follow-ups></div>
                    </section>
                </x-slot:attachments>
                <p data-bino-text></p>
                <small data-bino-notice></small>
            </x-explore.bino-message>
        </template>
        <template data-bino-user><x-explore.bino-message variant="user"><p data-bino-text></p></x-explore.bino-message></template>
        <template data-bino-card>
            <article class="es-bino-suggestion">
                <div class="es-bino-suggestion__media">
                    <span class="es-bino-suggestion__no-image">Foto belum tersedia</span>
                    <span class="es-bino-suggestion__category" data-bino-category></span>
                </div>
                <div class="es-bino-suggestion__body">
                    <div class="es-bino-suggestion__description">
                        <h3 data-bino-title></h3>
                        <p data-bino-location></p>
                        <small data-bino-rating></small>
                    </div>
                    <p data-bino-price></p>
                    <ul data-bino-facts></ul>
                    <div class="es-bino-suggestion__actions"><a class="es-button" data-bino-link>Lihat Detail</a></div>
                </div>
            </article>
        </template>
    </div>
@endsection

@section('public-footer')
    <footer class="es-bino-footer" id="tentang">
        <div class="es-container">
            <x-explore.bino-composer />
            <noscript><p>JavaScript diperlukan untuk percakapan. Tautan katalog tetap tersedia.</p></noscript>
        </div>
    </footer>
@endsection
