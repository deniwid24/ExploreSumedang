<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Destination;
use Illuminate\Database\Seeder;

class DestinationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->callWith(CategorySeeder::class, ['type' => 'destination']);

        foreach ([
            [
                'slug' => 'demo-wisata-perbukitan',
                'name' => 'Wisata Perbukitan — Data Contoh',
                'category' => 'demo-alam',
                'summary' => 'Data contoh: gambaran perjalanan santai di lanskap perbukitan.',
                'description' => "Data contoh untuk menguji tampilan destinasi dengan tema perbukitan. Nama dan uraian ini merupakan demonstrasi, bukan informasi tempat wisata terverifikasi.\n\nHarga, alamat, koordinat, dan jam operasional sengaja belum diisi sebelum tersedia sumber yang dapat diverifikasi.",
            ],
            [
                'slug' => 'demo-wisata-tepi-air',
                'name' => 'Wisata Tepi Air — Data Contoh',
                'category' => 'demo-alam',
                'summary' => 'Data contoh: inspirasi konten wisata dengan tema ruang terbuka di tepi air.',
                'description' => "Data contoh untuk menguji katalog wisata bertema tepi air. Konten ini tidak menyatakan adanya destinasi atau fasilitas tertentu di Kabupaten Sumedang.\n\nSilakan menggantinya dengan informasi yang telah diverifikasi sebelum digunakan sebagai panduan perjalanan.",
            ],
            [
                'slug' => 'demo-wisata-budaya',
                'name' => 'Wisata Budaya — Data Contoh',
                'category' => 'demo-budaya',
                'summary' => 'Data contoh: gambaran penyajian cerita dan pengalaman bertema budaya lokal.',
                'description' => "Data contoh untuk mendemonstrasikan kategori wisata budaya. Nama dan cerita ini tidak mewakili lokasi, acara, atau pengelola wisata yang telah diverifikasi.\n\nInformasi operasional akan dilengkapi setelah pengelola memastikan sumber dan kebenarannya.",
            ],
        ] as $example) {
            $category = Category::query()
                ->where('slug', $example['category'])
                ->where('type', 'destination')
                ->where('is_active', true)
                ->first();

            if ($category === null) {
                continue;
            }

            $destination = Destination::withTrashed()->firstOrNew(['slug' => $example['slug']]);

            if ($destination->exists) {
                continue;
            }

            $destination->fill([
                'category_id' => $category->id,
                'name' => $example['name'],
                'summary' => $example['summary'],
                'description' => $example['description'],
                'address' => 'Belum diverifikasi (data contoh)',
                'district' => 'Belum diverifikasi (data contoh)',
                'latitude' => null,
                'longitude' => null,
                'ticket_price' => null,
                'opening_hours' => null,
            ]);
            $destination->status = 'published';
            $destination->published_at = now();
            $destination->save();
        }
    }
}
