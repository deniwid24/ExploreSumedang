@php
    $samples = [
        ['ubi', 'Sentra Ubi Cilembu Al-Barokah', 'Pamulihan, Cilembu', 'Paling Laris', '4.9', '410+', 'Ubi madu asli bergetah manis legit dipanggang langsung di tempat.', 'Rp 20.000', 'kg (Oven Bakar Legit)'],
        ['tahu', 'Tahu Sumedang Bungkeng Box Tradisional', 'Kota Sumedang', 'Legendaris', '4.9', '780+', 'Kemasan bongsang anyaman bambu tahan panas untuk perjalanan luar kota.', 'Rp 35.000', 'bongsang isi 25 pcs'],
        ['opak', 'Opak Ketan Conggeang Juara', 'Conggeang, Sumedang', null, '4.8', '190+', 'Opak bakar renyah berbahan beras ketan murni gurih tanpa pengawet.', 'Rp 25.000', 'bks'],
        ['kopi', 'Kopi Buhun Tampomas', 'Cimalaka, Lereng Tampomas', 'Kopi Spesialti', '4.9', '130+', 'Biji kopi arabika single origin aroma floral dan rempah Priangan.', 'Rp 45.000', '200gr'],
        ['oncom', 'Oncom Pasir Reungit Khas Sumedang', 'Paseh, Sumedang', null, '4.7', '95', 'Olahan oncom gurih khas untuk sambal dan pepes tradisional.', 'Rp 15.000', 'bks'],
        ['salak', 'Salak Manis Bongkok', 'Paseh, Sumedang', null, '4.7', '80', 'Buah salak endemik berdaging tebal rasa manis renyah.', 'Rp 18.000', 'kg'],
    ];
    $fields = ['image', 'name', 'location', 'badge', 'rating', 'reviews', 'description', 'price', 'unit'];
@endphp

<div class="oleh-oleh-grid">
    @foreach($samples as $sample)
        <x-explore.oleh-oleh-card :sample="array_combine($fields, $sample)" />
    @endforeach
</div>
