<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\PartnerApplication;
use App\Models\Umkm;
use App\Models\UmkmProduct;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoMitraSeeder extends Seeder
{
    private const EMAIL = 'mitra.demo@exploresumedang.test';

    private const PASSWORD = 'DemoMitra2026!';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        DB::transaction(function (): void {
            $category = Category::query()->firstOrCreate(
                ['slug' => 'kuliner'],
                [
                    'type' => 'umkm',
                    'name' => 'Kuliner',
                    'description' => 'Kategori kuliner untuk akun demo mitra.',
                    'is_active' => true,
                    'sort_order' => 10,
                ],
            );
            $category->update([
                'type' => 'umkm',
                'is_active' => true,
            ]);

            $user = User::query()->firstOrCreate(
                ['email' => self::EMAIL],
                [
                    'name' => 'Mitra Demo ExploreSumedang',
                    'email_verified_at' => now(),
                    'password' => Hash::make(self::PASSWORD),
                    'role' => 'mitra',
                    'partner_suspended_at' => null,
                    'partner_suspension_reason' => null,
                ],
            );

            $business = Umkm::withTrashed()->updateOrCreate(
                ['slug' => 'demo-mitra-exploresumedang'],
                [
                    'category_id' => $category->id,
                    'owner_id' => $user->id,
                    'name' => 'Warung Tahu Demo Sumedang',
                    'summary' => 'Usaha kuliner demo untuk pengujian dashboard mitra.',
                    'description' => 'Profil demo yang menampilkan pengalaman dashboard mitra ExploreSumedang. Data ini hanya digunakan untuk pengujian UI/UX.',
                    'address' => 'Jl. Demo Mitra No. 10, Kabupaten Sumedang',
                    'district' => 'Sumedang Utara',
                    'latitude' => -6.8586000,
                    'longitude' => 107.9206000,
                    'contact_phone' => '081234567890',
                    'contact_email' => self::EMAIL,
                    'website_url' => null,
                    'opening_hours' => [
                        'monday' => '08:00-17:00',
                        'tuesday' => '08:00-17:00',
                        'wednesday' => '08:00-17:00',
                        'thursday' => '08:00-17:00',
                        'friday' => '08:00-17:00',
                        'saturday' => '08:00-17:00',
                        'sunday' => 'Tutup',
                    ],
                    'status' => 'published',
                    'published_at' => now(),
                ],
            );
            if ($business->trashed()) {
                $business->restore();
            }

            $application = PartnerApplication::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'owner_whatsapp' => '081234567890',
                    'business_name' => $business->name,
                    'category_id' => $category->id,
                    'business_address' => $business->address,
                    'status' => PartnerApplication::STATUS_APPROVED,
                    'terms_version' => 'demo-v1',
                    'terms_accepted_at' => now(),
                    'reviewed_at' => now(),
                    'reviewed_by' => null,
                    'approved_umkm_id' => $business->id,
                ],
            );
            $application->approved_umkm_id = $business->id;
            $application->save();

            foreach ([
                ['Tahu Sumedang Demo', 'Tahu khas untuk keperluan pengujian dashboard.', 15000, 'porsi'],
                ['Es Cendol Demo', 'Minuman contoh untuk melihat tampilan produk.', 10000, 'gelas'],
                ['Paket Oleh-Oleh Demo', 'Paket contoh berisi aneka camilan.', 35000, 'paket'],
            ] as [$name, $description, $price, $unit]) {
                UmkmProduct::query()->updateOrCreate(
                    ['umkm_id' => $business->id, 'name' => $name],
                    [
                        'description' => $description,
                        'price_rupiah' => $price,
                        'unit' => $unit,
                        'kind' => str_contains(mb_strtolower($name), 'es ') ? 'drink' : 'food',
                        'status' => 'published',
                        'is_available' => true,
                    ],
                );
            }
        });
    }
}
