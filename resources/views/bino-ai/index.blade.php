@extends('layouts.public-v2')

@section('title', 'Bino AI')

@section('content')
    <div class="es-container es-public-page es-bino" data-bino>
        <header class="es-card es-bino__identity">
            <x-explore.bino-mark :size="56" />
            <div class="es-bino__intro">
                <div class="es-bino__title">
                    <h1>Bino AI</h1>
                    <span @class(['es-bino__badge', 'es-bino__badge--ready' => $providerEnabled])>
                        <span aria-hidden="true"></span>{{ $providerEnabled ? 'Gemini dikonfigurasi' : 'Katalog lokal' }}
                    </span>
                </div>
                <p>Asisten Wisata dan UMKM Sumedang</p>
            </div>
            <button class="es-button es-button--icon es-bino__reset" type="button" data-bino-reset
                aria-label="Reset percakapan" aria-describedby="bino-status">
                <img src="{{ asset('images/bino-v2/reset.svg') }}" alt="">
            </button>
        </header>

        <div class="es-bino__content">
            <section class="es-bino__chat" aria-labelledby="bino-thread-heading">
                <h2 id="bino-thread-heading" class="sr-only">Percakapan</h2>
                <p id="bino-status" class="es-bino-state" role="status" data-bino-status>
                    {{ $providerEnabled ? 'Gemini dikonfigurasi. Pertanyaan dicocokkan dengan katalog publik; hindari membagikan informasi pribadi.' : 'Gemini belum aktif. Bino menggunakan pencarian katalog lokal yang tersedia.' }}
                </p>

                <div class="es-bino__starters" data-bino-starters>
                    <section class="es-bino__welcome" aria-labelledby="bino-welcome-title">
                        <x-explore.bino-mark :size="88" />
                        <div>
                            <p class="es-bino__eyebrow">Jelajahi Sumedang bersama</p>
                            <h2 id="bino-welcome-title">Halo! Saya Bino AI</h2>
                            <p>Saya membantu menemukan wisata, kuliner, oleh-oleh, dan kerajinan khas Sumedang berdasarkan informasi yang tersedia di katalog.</p>
                            <p class="es-bino__welcome-prompt">Mulai bertanya atau pilih salah satu topik:</p>
                        </div>
                        <nav class="es-bino__quick-prompts" aria-label="Pertanyaan cepat">
                            <a href="{{ route('wisata.index') }}" data-bino-prompt="Rekomendasi wisata di Sumedang.">
                                <img src="{{ asset('images/bino-v2/nature.svg') }}" alt="">
                                <span>Wisata di Sumedang</span>
                            </a>
                            <a href="{{ route('umkm.index', ['category' => 'kuliner']) }}" data-bino-prompt="Rekomendasikan tempat kuliner di Sumedang berdasarkan katalog">
                                <img src="{{ asset('images/bino-v2/food.svg') }}" alt="">
                                <span>Kuliner khas Sumedang</span>
                            </a>
                            <a href="{{ route('umkm.index', ['category' => 'oleh-oleh']) }}" data-bino-prompt="Rekomendasi oleh-oleh">
                                <img src="{{ asset('images/bino-v2/souvenir.svg') }}" alt="">
                                <span>Oleh-oleh khas Sumedang</span>
                            </a>
                            <a href="{{ route('umkm.index', ['category' => 'kerajinan']) }}" data-bino-prompt="Rekomendasi kerajinan">
                                <img src="{{ asset('images/bino-v2/craft.svg') }}" alt="">
                                <span>Kerajinan lokal Sumedang</span>
                            </a>
                            @forelse($quickPrompts as $quickPrompt)
                                <a href="{{ route('bino-ai.index') }}" data-bino-prompt="{{ $quickPrompt->prompt }}">
                                    <img src="{{ asset('images/bino-v2/'.$quickPrompt->icon.'.svg') }}" alt="">
                                    <span>{{ $quickPrompt->label }}</span>
                                </a>
                            @empty
                                <a href="{{ route('wisata.index') }}" data-bino-prompt="Rekomendasi wisata di Sumedang.">
                                    <img src="{{ asset('images/bino-v2/nature.svg') }}" alt="">
                                    <span>Wisata di Sumedang</span>
                                </a>
                            @endforelse
                        </nav>
                    </section>

                    <section class="es-bino__recommendations" aria-labelledby="bino-recommendations">
                        <div class="es-bino__section-heading">
                            <div>
                                <p class="es-bino__eyebrow">Mulai dari katalog</p>
                                <h2 id="bino-recommendations">Jelajahi pilihan lokal</h2>
                            </div>
                            <p>Hanya menampilkan informasi dan foto yang tersedia.</p>
                        </div>
                        <div class="es-bino__cards">
                            @foreach($catalogRecommendations as $recommendation)
                                <article class="es-bino-catalog-card">
                                    <a class="es-bino-catalog-card__media" href="{{ $recommendation['href'] }}"
                                        aria-label="Jelajahi katalog {{ $recommendation['label'] }}">
                                        @if($recommendation['card']['image'] ?? null)
                                            <img src="{{ $recommendation['card']['image']['url'] }}"
                                                alt="{{ $recommendation['card']['image']['alt'] }}" loading="lazy"
                                                class="es-bino-catalog-card__photo" data-bino-catalog-photo>
                                            <x-explore.catalog-placeholder :category="$recommendation['key']"
                                                hidden data-bino-image-fallback />
                                        @else
                                            <x-explore.catalog-placeholder :category="$recommendation['key']" />
                                        @endif
                                        <span>{{ $recommendation['label'] }}</span>
                                    </a>
                                    <div class="es-bino-catalog-card__body">
                                        <h3>{{ $recommendation['card']['title'] ?? 'Jelajahi '.$recommendation['label'] }}</h3>
                                        <p>{{ $recommendation['card']['summary'] ?? $recommendation['description'] }}</p>
                                        @if(($recommendation['card']['rating'] ?? null) !== null)
                                            <p>{{ number_format((float) $recommendation['card']['rating'], 1, '.', '') }}
                                                ({{ $recommendation['card']['reviewCount'] }} ulasan)</p>
                                        @endif
                                        <a href="{{ $recommendation['href'] }}">Buka katalog <span aria-hidden="true">→</span></a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>

                    <aside class="es-bino__tip" aria-labelledby="bino-tip">
                        <img src="{{ asset('images/bino-v2/tip.svg') }}" alt="">
                        <p><strong id="bino-tip">Tips Bino:</strong> Periksa jam operasional, tiket, dan rute pada halaman detail sebelum berkunjung.</p>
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
                <p class="es-bino-state es-bino-pending" data-bino-pending aria-hidden="true" hidden>
                    <x-explore.bino-mark :size="28" />
                    <span>Bino sedang menyiapkan jawaban</span>
                    <span class="es-bino-pending__dots" aria-hidden="true"><i></i><i></i><i></i></span>
                </p>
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
                    <x-explore.catalog-placeholder data-bino-placeholder />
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
