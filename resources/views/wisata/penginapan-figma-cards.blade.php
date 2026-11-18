@php
    $samples = [
        ['riverside', 'Glamping Riverside Citengah', 'Citengah, Sumedang Selatan', 'popular', 'Terpopuler', '5.0', '210+', ['Tenda Mewah Tepi Sungai', 'Api Unggun', 'Sarapan Sunda', 'Free WiFi'], 'Rp 450.000', 'malam'],
        ['toga-hill', 'Toga Hill Resort & Villa', 'Sukajaya, Sumedang Selatan', 'hill', 'Panorama Hill', '4.8', '185', ['Kolam Renang Bukit', 'View Panorama Kota', 'Restoran Lesehan'], 'Rp 380.000', 'malam'],
        ['sapphire', 'Sapphire City Hotel Sumedang', 'Kota Sumedang', 'city', 'Pusat Kota', '4.7', '320+', ['Kamar Modern', 'AC Dingin', 'Smart TV', 'Dekat Sentra Tahu'], 'Rp 320.000', 'malam'],
        ['tampomas', 'Villa Nuansa Alam Tampomas', 'Cimalaka, Sumedang', 'family', 'Rekomendasi Keluarga', '4.9', '110', ['Kapasitas 8 Orang', 'Kolam Air Hangat Alami', 'Dapur Lengkap'], 'Rp 750.000', 'unit'],
        ['eiger', 'Eiger Coffee Glamp Camp', 'Jatinangor, Sumedang', null, null, '4.8', '95', ['Hutan Pinus Sejuk', 'Coffee Bar', 'Outdoor Cinema'], 'Rp 290.000', 'malam'],
        ['situraja', 'Homestay Asri Situraja', 'Situraja, Sumedang', 'budget', 'Hemat Budget', '4.7', '75', ['Ramah Kantong', 'Suasana Pedesaan', 'Teh Pagi Gratis'], 'Rp 180.000', 'malam'],
    ];
    $fields = ['image', 'name', 'location', 'icon', 'badge', 'rating', 'reviews', 'facilities', 'price', 'unit'];
@endphp

<div class="penginapan-grid">
    @foreach($samples as $sample)
        <x-explore.penginapan-card :sample="array_combine($fields, $sample)" />
    @endforeach
</div>
