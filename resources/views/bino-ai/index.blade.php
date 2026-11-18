@extends('layouts.public')

@section('title', 'Bino AI')
@section('public-header', '')
@section('public-footer', '')

@push('page-styles')
    @vite(['resources/css/explore-home.css', 'resources/css/explore-bino.css'])
@endpush

@section('content')
    @php
        $isPreview = app()->environment(['local', 'testing']);
        $accountRoute = auth('web')->check() ? 'dashboard' : 'login';
    @endphp

    <div class="home-frame bino-frame">
        <header class="home-header">
            <x-explore.home-navigation class="home-header-nav" active="bino-ai" />
            <x-explore.desktop-navigation class="col-start-2 justify-self-center" />
            <a class="home-account" @if(Route::has($accountRoute)) href="{{ route($accountRoute) }}" @else aria-disabled="true" @endif aria-label="Akun">
                <i class="home-icon home-icon-account" aria-hidden="true"></i>
            </a>
        </header>

        <div class="home-inset bino-content">
            <section class="bino-identity" aria-labelledby="bino-title">
                <div class="bino-identity-avatar">
                    <img src="{{ asset('images/bino-ai/mascot.webp') }}" width="56" height="54" alt="">
                    @if($isPreview)<span class="bino-presence" aria-hidden="true"></span>@endif
                </div>
                <div>
                    <div class="bino-identity-heading">
                        <h1 id="bino-title">Bino AI</h1>
                        @if($isPreview)
                            <span class="bino-status" aria-label="Aktif pada contoh desain"><span class="bino-dot" aria-hidden="true"></span>Aktif</span>
                        @endif
                    </div>
                    <p>Pemandu Digital &amp;<br class="bino-mobile-break"> Sahabat Jelajah<br class="bino-mobile-break"> Sumedang</p>
                </div>
            </section>

            <div class="bino-topics" role="group" aria-label="Contoh pertanyaan">
                <button type="button" disabled><i class="bino-icon bino-icon-topic-food" aria-hidden="true"></i>Tahu Legendaris</button>
                <button type="button" disabled><i class="bino-icon bino-icon-topic-nature" aria-hidden="true"></i>Alam Citengah</button>
                <button type="button" disabled><i class="bino-icon bino-icon-topic-souvenir" aria-hidden="true"></i>Oleh-Oleh Khas</button>
                <button type="button" disabled><i class="bino-icon bino-icon-topic-hotel" aria-hidden="true"></i>Hotel Keluarga</button>
            </div>

            @if($isPreview)
                @include('bino-ai.preview')
            @endif

            <div class="bino-composer-wrap">
                <p id="bino-composer-status" class="sr-only">Ini adalah pratinjau antarmuka. Percakapan, gambar, dan mikrofon belum tersedia.</p>
                <div class="bino-composer" role="group" aria-label="Pesan Bino AI" aria-describedby="bino-composer-status">
                    <button type="button" disabled aria-label="Tambah gambar"><i class="bino-icon bino-icon-image" aria-hidden="true"></i></button>
                    <input type="text" aria-label="Pesan untuk Bino AI" placeholder="Tanya apa saja ke Bino AI..." disabled>
                    <button type="button" disabled aria-label="Mikrofon"><i class="bino-icon bino-icon-microphone" aria-hidden="true"></i></button>
                    <button class="bino-send" type="button" disabled aria-label="Kirim pesan"><i class="bino-icon bino-icon-send" aria-hidden="true"></i></button>
                </div>
                @if($isPreview)
                    <p class="bino-source"><span class="bino-dot" aria-hidden="true"></span>Contoh informasi pada pratinjau Bino AI</p>
                @endif
            </div>
        </div>

        <x-explore.home-navigation class="home-bottom-nav" active="bino-ai" />
    </div>
@endsection
