@extends('layouts.public')

@section('title', 'Tentang ExploreSumedang')
@section('public-header', '')
@section('public-footer', '')

@push('page-styles')
    @vite(['resources/css/explore-home.css', 'resources/css/explore-about.css'])
@endpush

@section('content')
    @php
        $isPreview = app()->environment(['local', 'testing']) && request()->query('preview') === 'figma';
        $accountRoute = auth('web')->check() ? 'dashboard' : 'login';
        $missions = [
            'Memperkenalkan destinasi wisata dan kuliner khas Sumedang.',
            'Membantu pengguna menemukan produk dan layanan lokal.',
            'Mendukung promosi UMKM dan pelaku usaha lokal.',
            'Mengembangkan rekomendasi yang relevan melalui Bino AI.',
        ];
        $contacts = [
            ['mail', 'green', 'Surel / Email', 'Belum tersedia'],
            ['camera', 'gold', 'Instagram', 'Belum tersedia'],
            ['location', 'peach', 'Kantor Sekretariat', 'Belum tersedia'],
            ['headset', 'green', 'Kontak pengaduan', 'Belum tersedia'],
        ];
        $services = [
            ['map', 'green', 'Direktori Potensi Lokal', 'Pencarian destinasi wisata, kuliner, penginapan, dan kategori lokal.', 'kategori.index'],
            ['robot', 'gold', 'Asisten Cerdas Bino AI', 'Pratinjau panduan wisata dan tanya jawab potensi daerah.', 'bino-ai.index'],
            ['megaphone', 'peach', 'Promosi & Kemitraan UMKM', 'Informasi tentang promosi usaha lokal. Pendaftaran mitra belum tersedia.', null],
            ['direction', 'green', 'Peta & Rute Interaktif', 'Panduan rute ke lokasi yang memiliki koordinat tersedia di halaman detail.', null],
            ['headset', 'gold', 'Layanan Informasi & Aduan', 'Kanal informasi dan pengaduan belum tersedia.', null],
        ];
    @endphp

    {!! file_get_contents(resource_path('images/about/icons.svg')) !!}

    <div class="home-frame about-frame">
        <header class="home-header about-header">
            <x-explore.home-navigation class="home-header-nav" active="about" />
            <x-explore.desktop-navigation class="col-start-2 justify-self-center" />
            <div class="about-header-controls">
                <a class="about-search" href="{{ route('kategori.index') }}" aria-label="Cari kategori potensi lokal">
                    <x-explore.about-icon name="search" />
                </a>
                @if(Route::has($accountRoute))
                    <a class="home-account" href="{{ route($accountRoute) }}" aria-label="Akun"><x-explore.about-icon name="account" /></a>
                @else
                    <span class="home-account" aria-disabled="true" aria-label="Akun belum tersedia"><x-explore.about-icon name="account" /></span>
                @endif
            </div>
        </header>

        <div class="home-inset about-content">
            <section class="about-hero" aria-labelledby="about-title">
                <h1 id="about-title" class="sr-only">Tentang ExploreSumedang</h1>
                <div class="about-hero-logo" aria-hidden="true"></div>
                <p class="about-hero-pill about-hero-label">Pusat Informasi &amp; Potensi Daerah</p>
                <p class="about-hero-pill about-hero-caption"><x-explore.about-icon name="mountain" />Pesona Alam &amp; Tradisi Tatar Pasundan</p>
            </section>

            <section class="about-panel about-intro" aria-labelledby="about-intro-title">
                <x-explore.about-icon name="seal" />
                <div>
                    <h2 id="about-intro-title" class="about-kicker">Mengenal Platform</h2>
                    <p>Explore Sumedang merupakan platform informasi digital yang membantu masyarakat dan wisatawan menemukan berbagai potensi lokal Sumedang, mulai dari destinasi wisata, kuliner khas, kerajinan, oleh-oleh, penginapan, hingga jasa lokal.</p>
                </div>
            </section>

            <section class="about-panel about-values about-vision" aria-labelledby="about-vision-title">
                <x-explore.about-icon name="eye" class="about-watermark" />
                <h2 id="about-vision-title"><span class="about-emblem about-green"><x-explore.about-icon name="eye" /></span>Visi</h2>
                <p>Menjadi platform informasi lokal yang memudahkan masyarakat mengenal dan menjelajahi potensi Sumedang.</p>
                <p class="about-vision-note"><x-explore.about-icon name="leaf" />Berbasis Keberlanjutan</p>
            </section>

            <section class="about-panel about-values about-mission" aria-labelledby="about-mission-title">
                <x-explore.about-icon name="flag" class="about-watermark" />
                <h2 id="about-mission-title"><span class="about-emblem about-green"><x-explore.about-icon name="flag" /></span>Misi</h2>
                <ul>
                    @foreach($missions as $mission)
                        <li><span class="about-emblem about-gold"><x-explore.about-icon name="check" /></span><span>{{ $mission }}</span></li>
                    @endforeach
                </ul>
            </section>

            <section class="about-bino" aria-labelledby="about-bino-title">
                <div class="about-bino-thumbnail" aria-hidden="true"></div>
                <div>
                    <p class="about-kicker">Smart Assistant</p>
                    <h2 id="about-bino-title">Kenali Bino AI</h2>
                    <p>Pratinjau pemandu pintar khas Sumedang untuk membantu menjelajahi potensi lokal.</p>
                </div>
            </section>

            <section class="about-panel about-contact" aria-labelledby="about-contact-title">
                <div class="about-panel-heading">
                    <h2 id="about-contact-title">Kontak Kami</h2>
                    @if($isPreview)
                        <span class="about-badge">Contoh Figma</span>
                    @endif
                </div>

                <dl class="about-contact-list">
                    @foreach($contacts as [$icon, $tone, $label, $example])
                        <div class="about-contact-row">
                            <span class="about-emblem about-{{ $tone }}"><x-explore.about-icon :name="$icon" /></span>
                            <div>
                                <dt>{{ $label }}</dt>
                                <dd>{{ $isPreview ? $example : 'Belum tersedia' }}</dd>
                            </div>
                        </div>
                    @endforeach
                </dl>

                <div class="about-complaint" aria-labelledby="about-complaint-title" role="group">
                    <h3 id="about-complaint-title"><span class="about-emblem about-green"><x-explore.about-icon name="feedback" /></span>Formulir Pesan Pengaduan &amp; Saran</h3>
                    <p>Sampaikan laporan kendala fasilitas wisata, kuliner/UMKM, atau aspirasi perbaikan layanan untuk Sumedang yang lebih baik.</p>

                    <fieldset disabled aria-describedby="about-complaint-status">
                        <legend>Kategori Pengaduan</legend>
                        <div class="about-complaint-categories">
                            @foreach(['Fasilitas Wisata', 'UMKM & Kuliner', 'Informasi Daerah', 'Lainnya'] as $category)
                                <label><input type="radio" name="about-complaint-category" @checked($loop->first)>{{ $category }}</label>
                            @endforeach
                        </div>

                        <label class="about-field">Nama Pelapor
                            <input type="text" placeholder="Nama lengkap Anda">
                        </label>
                        <label class="about-field">Kontak / Email Pelapor
                            <input type="text" placeholder="Email atau No. WhatsApp">
                        </label>
                        <label class="about-field">Isi Pesan Pengaduan / Masukan
                            <textarea placeholder="Ceritakan kendala, detail lokasi, atau saran perbaikan Anda..."></textarea>
                        </label>
                    </fieldset>

                    <p class="about-complaint-note" id="about-complaint-status"><x-explore.about-icon name="shield" />Fitur pengaduan belum tersedia. Pratinjau formulir ini tidak menerima atau mengirim data.</p>
                    <button type="button" class="about-complaint-send" disabled aria-describedby="about-complaint-status"><x-explore.about-icon name="send" />Kirim Pengaduan</button>
                </div>
            </section>

            <section class="about-panel about-services" aria-labelledby="about-services-title">
                <div class="about-panel-heading">
                    <div>
                        <p class="about-kicker">Fasilitas &amp; Fitur Terpadu</p>
                        <h2 id="about-services-title">Layanan Kami</h2>
                    </div>
                    <span class="about-badge">Explore</span>
                </div>
                <ul>
                    @foreach($services as [$icon, $tone, $label, $description, $route])
                        <li>
                            <div class="about-service-row">
                                <span class="about-emblem about-{{ $tone }}"><x-explore.about-icon :name="$icon" /></span>
                                <div class="about-service-copy">
                                    <h3>
                                        @if($route)
                                            <a href="{{ route($route) }}">{{ $label }}</a>
                                        @else
                                            <span aria-disabled="true">{{ $label }}<span class="sr-only"> — tautan belum tersedia</span></span>
                                        @endif
                                    </h3>
                                    <p>{{ $description }}</p>
                                </div>
                                <x-explore.about-icon name="chevron" class="about-chevron" />
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        <footer class="about-footer">
            @if($isPreview)
                <section aria-labelledby="about-support-title">
                    <h2 id="about-support-title">Contoh Lencana</h2>
                    <ul class="about-partners" aria-label="Contoh kategori lencana pada desain">
                        @foreach([['institution', 'green', 'Pariwisata'], ['palette', 'gold', 'Kerajinan'], ['store', 'peach', 'Usaha Lokal'], ['globe', 'mint', 'Wisata']] as [$icon, $tone, $name])
                            <li><span class="about-emblem about-{{ $tone }}"><x-explore.about-icon :name="$icon" /></span>{{ $name }}</li>
                        @endforeach
                    </ul>
                    <p class="about-preview-note">Lencana contoh Figma</p>
                </section>
            @endif
            <p class="about-copyright">&copy; {{ date('Y') }} Explore Sumedang. Proyek pembelajaran.</p>
        </footer>

        <x-explore.home-navigation class="home-bottom-nav" active="about" />
    </div>
@endsection
