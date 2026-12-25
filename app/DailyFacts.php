<?php

namespace App;

class DailyFacts
{
    /** @return array{category: string, text: string, source: string} */
    public function today(): array
    {
        $facts = [
            [
                'category' => 'Geografi',
                'text' => 'Kabupaten Sumedang terletak di Provinsi Jawa Barat dan memiliki beragam destinasi alam serta kawasan budaya.',
                'source' => 'Profil daerah Sumedang',
            ],
            [
                'category' => 'Wisata',
                'text' => 'Waduk Jatigede di Sumedang memanfaatkan aliran Sungai Cimanuk untuk irigasi dan penyediaan air baku.',
                'source' => 'Informasi destinasi Jatigede',
            ],
            [
                'category' => 'Wisata',
                'text' => 'Curug Cinulang tercatat sebagai destinasi wisata lokal dalam katalog ExploreSumedang.',
                'source' => 'Katalog ExploreSumedang',
            ],
            [
                'category' => 'Wisata',
                'text' => 'Kampung Toga Sumedang tercatat sebagai destinasi wisata lokal dalam katalog ExploreSumedang.',
                'source' => 'Katalog ExploreSumedang',
            ],
            [
                'category' => 'Kuliner',
                'text' => 'Tahu Sumedang merupakan salah satu identitas kuliner yang paling dikenal dari Kabupaten Sumedang.',
                'source' => 'Profil kuliner daerah',
            ],
            [
                'category' => 'Kuliner',
                'text' => 'Tahu Bungkeng tercatat sebagai kuliner khas yang dipromosikan dalam katalog ExploreSumedang.',
                'source' => 'Katalog ExploreSumedang',
            ],
            [
                'category' => 'Kuliner',
                'text' => 'Sate Iting Sumedang tercatat sebagai kuliner dalam katalog ExploreSumedang.',
                'source' => 'Katalog ExploreSumedang',
            ],
            [
                'category' => 'Kerajinan',
                'text' => 'Rumah Batik Kasumedangan tercatat sebagai usaha kerajinan dalam katalog ExploreSumedang.',
                'source' => 'Katalog ExploreSumedang',
            ],
            [
                'category' => 'Oleh-Oleh',
                'text' => 'Tahu dan opak termasuk produk oleh-oleh yang dipromosikan dalam katalog ExploreSumedang.',
                'source' => 'Katalog ExploreSumedang',
            ],
        ];

        $dayIndex = (int) now()->format('z');
        $year = (int) now()->format('Y');

        return $facts[($year + $dayIndex) % count($facts)];
    }
}
