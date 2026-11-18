@php
    $samples = [
        ['nabawadatala', 'Nabawadatala Citengah', 'Citengah, Sumedang Selatan', 'Rp 20.000', 'Tiket Masuk', 'Wisata alam tepi sungai pegunungan dengan glamping ramah keluarga, air jernih segar, dan…', 'popular', 'Terpopuler', '5.0', 310, 'Wisata Sungai', ['Glamping', 'Resto Sungai']],
        ['kampung-toga', 'Kampung Toga', 'Sumedang Selatan', 'Rp 15.000', 'Tiket Masuk', 'Pusat paralayang terkenal, kolam renang bernuansa bukit, kebun tanaman obat keluarga…', 'paragliding', 'Spot Paralayang', '4.8', 430, 'Bukit & Wahana', ['Kolam Renang', 'Sunset Spot']],
        ['curug-cinulang', 'Curug Cinulang', 'Cimanggung, Sumedang', 'Rp 15.000', 'Tiket Masuk', 'Dua aliran air terjun gagah berdampingan dengan udara sejuk pegunungan, trek jembatan', 'natural', 'Alami', '4.7', 280, 'Air Terjun Kembar', ['Jembatan Foto', 'Trekking']],
        ['tahura', 'Tahura Gunung Palasari', 'Kota Sumedang', 'Rp 10.000', 'Tiket Masuk', 'Hutan kota bersejarah dengan benteng peninggalan kolonial Belanda, jalur jogging teduh', 'history', 'Situs Sejarah', '4.6', 190, 'Hutan Kota', ['Benteng Kuno', 'Jogging Track']],
        ['jatigede', 'Danau Jatigede & Al-Kamil', 'Jatigede, Sumedang', 'Rp 25.000', 'Tiket Kawasan', 'Kawasan waduk raksasa dengan arsitektur memukau Masjid Al-Kamil berbentuk bunga…', 'landmark', 'Ikonik', '4.9', 520, 'Landmark Wisata', ['Wisata Religi', 'Tur Perahu']],
        ['gajah-depa', 'Wisata Air Gajah Depa', 'Cimalaka, Sumedang', 'Rp 30.000', 'Tiket Masuk', 'Taman rekreasi air modern terlengkap di Sumedang dengan aneka seluncuran air berpacu', 'family', 'Keluarga', '4.7', 340, 'Waterpark Seru', ['Wahana Air', 'Gazebo Keluarga']],
    ];
    $fields = ['image', 'name', 'location', 'price', 'ticket', 'description', 'icon', 'badge', 'rating', 'reviews', 'theme', 'tags'];
@endphp

<div class="wisata-grid">
    @foreach($samples as $sample)
        <x-explore.destination-card :sample="array_combine($fields, $sample)" />
    @endforeach
</div>
