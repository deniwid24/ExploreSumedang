<section class="bino-thread" aria-label="Contoh percakapan dari desain Figma">
    <x-explore.bino-message variant="greeting" timestamp="09:41 AM • Pemandu Bino">
        <p><strong>Sampurasun<br class="bino-mobile-break"> wargi!</strong> <img class="bino-inline-emoji" src="{{ asset('images/bino-ai/greeting-emoji.webp') }}" width="14" height="14" alt="🙏"> Saya<br class="bino-mobile-break"> Bino AI,<br class="bino-mobile-break"> asisten pintar<br class="bino-mobile-break"> wisata Kabupaten<br class="bino-mobile-break"> Sumedang.</p>
        <p>Siap menemani<br class="bino-mobile-break"> petualangan Anda<br class="bino-mobile-break"> menjelajahi<br class="bino-mobile-break"> keindahan alam,<br class="bino-mobile-break"> jejak<br class="bino-mobile-break"> sejarah Kerajaan<br class="bino-mobile-break"> Sumedang<br class="bino-mobile-break"> Larang,<br class="bino-mobile-break"> hingga mencicipi<br class="bino-mobile-break"> kelezatan tahu<br class="bino-mobile-break"> bungkeng khas<br class="bino-mobile-break"> nusantara. Mau<br class="bino-mobile-break"> jalan-<br class="bino-mobile-break">jalan ke mana kita<br class="bino-mobile-break"> hari ini?</p>
    </x-explore.bino-message>

    <x-explore.bino-message variant="user" timestamp="09:42 AM">
        <p>Bino, tolong rekomendasi tempat sejuk<br class="bino-mobile-break"> di Citengah yang cocok buat santai<br class="bino-mobile-break"> bareng keluarga dong!</p>
    </x-explore.bino-message>

    <x-explore.bino-message variant="recommendations" timestamp="09:42 AM • Contoh Rekomendasi">
        <p>Pilihan mantap! Kawasan<br class="bino-mobile-break"> Citengah di<br class="bino-mobile-break"> Sumedang Selatan terkenal<br class="bino-mobile-break"> dengan udara<br class="bino-mobile-break"> pegunungan yang sangat<br class="bino-mobile-break"> segar dan aliran<br class="bino-mobile-break"> sungai jernih. Berikut<br class="bino-mobile-break"> destinasi favorit<br class="bino-mobile-break"> keluarga yang paling<br class="bino-mobile-break"> direkomendasikan:</p>

        <div class="bino-recommendations">
            <article class="bino-recommendation">
                <div class="bino-recommendation-photo">
                    <img src="{{ asset('images/bino-ai/terrace.webp') }}" width="512" height="286" alt="">
                    <span class="bino-recommendation-badge bino-popular">Paling Populer</span>
                    <span class="bino-rating"><i class="bino-icon bino-icon-rating" aria-hidden="true"></i><strong>4.8</strong> (640 ulasan)</span>
                </div>
                <div class="bino-recommendation-body">
                    <h2>Kampung Ladang &amp; River Citengah</h2>
                    <p class="bino-recommendation-meta"><i class="bino-icon bino-icon-pin" aria-hidden="true"></i><span><span class="bino-meta-lead">Citengah, Sumedang Selatan • 25 Menit dari</span> Alun-Alun</span></p>
                    <div class="bino-ticket">
                        <p>Tiket Masuk <strong>Rp<br class="bino-mobile-break"> 15.000 /<br class="bino-mobile-break"> org</strong></p>
                        <button type="button" disabled>Lihat Rute<i class="bino-icon bino-icon-route" aria-hidden="true"></i></button>
                    </div>
                </div>
            </article>

            <article class="bino-recommendation bino-recommendation-culinary">
                <div class="bino-recommendation-photo">
                    <img src="{{ asset('images/bino-ai/culinary.webp') }}" width="512" height="279" alt="">
                    <span class="bino-recommendation-badge">Kuliner Legendaris</span>
                </div>
                <div class="bino-recommendation-body">
                    <h2>Saung Tahu Renyah Citengah</h2>
                    <p class="bino-recommendation-meta"><i class="bino-icon bino-icon-culinary" aria-hidden="true"></i><span><span class="bino-meta-lead">Resto Keluarga Tepi Sawah • Buka s/d 20.00</span> WIB</span></p>
                </div>
            </article>
        </div>

        <p class="bino-tip"><img class="bino-inline-emoji" src="{{ asset('images/bino-ai/tip-emoji.webp') }}" width="11" height="11" alt=""> Tips Bino: Datang sebelum<br class="bino-mobile-break"> pukul 11.00 WIB agar<br class="bino-mobile-break"> suasana tepi sungai masih sejuk<br class="bino-mobile-break"> dan belum terlalu<br class="bino-mobile-break"> ramai!</p>
    </x-explore.bino-message>
</section>
