@php
    $samples = [
        ['pnseafood', ['PNSEAFOOD', 'Tanjungsari'], 'Tanjungsari, Sumedang', 'Terpopuler', '5.0', '50', 'Rp 25.000 - 85.000', 'Ikan laut & tawar segar pilihan bakar bumbu rujak pedas manis otentik khas Priangan. Suasana…', ['Ikan Bakar', 'Sambal Rujak', 'Lesehan Asri']],
        ['bungkerng', ['Tahu Bungkerng', 'Asli 1917'], 'Kota Sumedang', 'Legendaris', '4.9', '850+', 'Rp 15.000 - 45.000', 'Pelopor tahu sumedang pertama sejak 1917 dengan kulit renyah gurih keemasan dan bagian', ['Resep Asli 1917', 'Kemasan Bongsang']],
        ['saung-teko', ['Rumah Makan', 'Saung Teko'], 'Cimalaka, Sumedang', 'Keluarga Pasundan', '4.8', '340+', 'Rp 30.000 - 75.000', 'Sensasi makan liwet kastrol komplit di atas saung terapung kolam ikan alami dengan…', ['Nasi Liwet Kastrol', 'Saung Terapung']],
        ['sate-iting', ['Sate Iting', 'Sumedang'], 'Kota Sumedang Selatan', 'Cita Rasa Juara', '4.8', '620+', 'Rp 35.000 - 65.000', 'Sate kambing dan sapi empuk juicy tanpa prengus dengan bumbu kecap pedas gurih serta', ['Sate Kambing Empuk', 'Gulai Tradisional']],
        ['citengah', ['Saung Tahu Renyah', 'Citengah'], 'Citengah, Sumedang Selatan', 'Tepi Sungai', '4.9', '290+', 'Rp 20.000 - 50.000', 'Menikmati tahu goreng hangat dadakan dan timbel komplit persis di tepian aliran sungai jernih', ['Wisata Sungai', 'Tahu Dadakan']],
        ['kopi-geulis', ['Kedai Kopi Geulis', 'Priangan'], 'Sukasari / Jatinangor', 'Kopi Spesialti', '4.9', '180+', 'Rp 18.000 - 40.000', 'Kopi arabika asli pegunungan Manglayang & Tampomas dengan seduhan manual brew dan…', ['Single Origin', 'Pemandangan Bukit']],
    ];
    $fields = ['image', 'title', 'location', 'badge', 'rating', 'reviews', 'price', 'description', 'tags'];
@endphp

<div class="kuliner-grid">
    @foreach($samples as $sample)
        <x-explore.kuliner-card :sample="array_combine($fields, $sample)" />
    @endforeach
</div>
