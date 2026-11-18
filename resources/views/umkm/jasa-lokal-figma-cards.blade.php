@php
    $samples = [
        ['pemandu', 'Pemandu Budaya Pasundan', 'Sumedang Selatan', 'Contoh Layanan', 'certified', '5.0', '88', 'Rp 200.000', 'hari', 'Pemandu sejarah Kerajaan Sumedang Larang, situs makam pahlawan Cut Nyak Dien, dan…'],
        ['overland', 'Sumedang Overland Tour & Travel', 'Kota Sumedang', 'Paket Populer', 'ticket', '4.9', '140+', 'Rp 350.000', 'paket', 'Paket keliling Danau Jatigede, sensasi paralayang Bukit Toga, dan wisata kuliner tahu…'],
        ['rental', 'Rental Mobil Tampomas Jaya', 'Tanjungsari & Jatinangor', 'Rekomendasi', 'thumb', '4.8', '210+', 'Rp 250.000', '24 jam', 'Avanza, Innova, HiAce dengan opsi lepas kunci atau sopir lokal berpengalaman melintasi rute…'],
        ['fotografi', 'Lensa Pasundan Fotografi & Drone', 'Jatinangor, Sumedang', 'Drone Ready', 'badge-camera', '4.9', '76', 'Rp 300.000', 'sesi', 'Dokumentasi liburan keluarga, prewedding alam terbuka, dan aerial video 4K keindahan…'],
        ['katering', 'Dapur Kastrol Katering Liwet Sunda', 'Rancakalong, Sumedang', 'Rombongan', 'group-meal', '4.9', '105', 'Rp 25.000', 'porsi', 'Nasi liwet kastrol khas Sunda komplit dengan ikan asin jambal, tahu Sumedang hangat, sambal'],
        ['renggong', 'Sanggar Seni Kuda Renggong Mekar Asri', 'Tanjungkerta, Sumedang', 'Seni Tradisi', 'theater', '4.8', '62', 'Rp 800.000', 'atraksi', 'Penampilan atraksi kesenian tradisional Kuda Renggong khas Sumedang lengkap dengan…'],
    ];
    $fields = ['image', 'name', 'location', 'badge', 'icon', 'rating', 'reviews', 'price', 'unit', 'description'];
@endphp

<div class="jasa-lokal-grid">
    @foreach($samples as $sample)
        <x-explore.jasa-lokal-card :sample="array_combine($fields, $sample)" />
    @endforeach
</div>
