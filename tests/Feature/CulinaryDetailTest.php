<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Umkm;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class CulinaryDetailTest extends TestCase
{
    use UsesIsolatedDatabase;

    #[TestWith(['local'])]
    #[TestWith(['testing'])]
    public function test_explicit_preview_renders_the_matching_public_culinary_detail_without_caching(string $environment): void
    {
        $business = $this->createBusiness();
        $this->app->instance('env', $environment);

        $this->get(route('umkm.show', ['slug' => $business->slug, 'preview' => 'figma']))
            ->assertOk()
            ->assertViewIs('umkm.show-kuliner')
            ->assertViewHas('isPreview', true)
            ->assertViewHas('business', fn (Umkm $record): bool => $record->is($business))
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertHeaderContains('Cache-Control', 'private')
            ->assertSeeText('Menu & Produk Unggulan Toko')
            ->assertSee('data:image/webp;base64,', false)
            ->assertDontSee('href="https://wa.me/', false)
            ->assertDontSee('href="https://www.google.com/maps/search/', false);
    }

    public function test_preview_links_to_maps_and_whatsapp_only_with_valid_business_data(): void
    {
        $business = $this->createBusiness([
            'address' => 'Alamat dari record pengujian.',
            'latitude' => -6.85,
            'longitude' => 107.92,
            'contact_phone' => '0812-3456-7890',
        ]);

        $this->get(route('umkm.show', ['slug' => $business->slug, 'preview' => 'figma']))
            ->assertOk()
            ->assertSeeText($business->address)
            ->assertSee('href="https://www.google.com/maps/search/?api=1&amp;query=-6.8500000%2C107.9200000"', false)
            ->assertSee('href="https://wa.me/6281234567890"', false);
    }

    #[TestWith(['production'])]
    #[TestWith(['staging'])]
    public function test_public_environments_render_only_real_data_in_the_culinary_detail(string $environment): void
    {
        $business = $this->createBusiness([
            'description' => 'Deskripsi katalog dari record pengujian.',
            'address' => 'Alamat dari record pengujian.',
            'opening_hours' => ['monday' => '09.00–14.00'],
        ]);
        $this->app->instance('env', $environment);

        $this->get(route('umkm.show', ['slug' => $business->slug, 'preview' => 'figma']))
            ->assertOk()
            ->assertViewIs('umkm.show')
            ->assertViewHas('isPreview', false)
            ->assertSeeText($business->description)
            ->assertSeeText($business->address)
            ->assertSeeText('09:00 – 14:00')
            ->assertSeeText('Katalog produk dan menu belum tersedia.')
            ->assertDontSeeText('Menu & Produk Unggulan Toko')
            ->assertDontSeeText('REKOMENDASI BINO AI')
            ->assertDontSeeText('ulasan terverifikasi')
            ->assertDontSee('data:image/webp;base64,', false);
    }

    #[TestWith([[]], 'absent')]
    #[TestWith([['preview' => 'other']], 'different value')]
    #[TestWith([['preview' => ['figma']]], 'array')]
    public function test_only_the_exact_scalar_opt_in_selects_the_figma_preview(array $query): void
    {
        $business = $this->createBusiness();

        $this->get(route('umkm.show', ['slug' => $business->slug] + $query))
            ->assertOk()
            ->assertViewIs('umkm.show')
            ->assertViewHas('isPreview', false)
            ->assertDontSeeText('Menu & Produk Unggulan Toko')
            ->assertDontSee('data:image/webp;base64,', false);
    }

    #[TestWith([['name' => 'PnSeafood'], []], 'business name')]
    #[TestWith([['district' => 'Jatinangor'], []], 'district')]
    #[TestWith([[], ['slug' => 'kuliner-lokal']], 'category slug')]
    #[TestWith([['slug' => 'demo-umkm-pnseafood'], []], 'demo record')]
    public function test_preview_does_not_replace_unrelated_public_business_details(array $attributes, array $category): void
    {
        $business = $this->createBusiness($attributes, $category);

        $this->get(route('umkm.show', ['slug' => $business->slug, 'preview' => 'figma']))
            ->assertOk()
            ->assertViewIs('umkm.show')
            ->assertSeeText($business->name);
    }

    #[TestWith(['draft', null, true, 'umkm'], 'draft')]
    #[TestWith(['published', 1, true, 'umkm'], 'future publication')]
    #[TestWith(['published', 0, false, 'umkm'], 'inactive category')]
    #[TestWith(['published', 0, true, 'destination'], 'wrong category type')]
    public function test_preview_keeps_ineligible_businesses_at_not_found(string $status, ?int $publicationDays, bool $categoryActive, string $categoryType): void
    {
        $this->freezeTime();
        $business = $this->createBusiness([
            'status' => $status,
            'published_at' => $publicationDays === null ? null : now()->addDays($publicationDays),
        ], ['is_active' => $categoryActive, 'type' => $categoryType]);

        $this->get(route('umkm.show', ['slug' => $business->slug, 'preview' => 'figma']))->assertNotFound();
    }

    public function test_preview_keeps_a_deleted_business_at_not_found(): void
    {
        $business = $this->createBusiness();
        $business->delete();

        $this->get(route('umkm.show', ['slug' => $business->slug, 'preview' => 'figma']))->assertNotFound();
    }

    public function test_preview_does_not_create_a_business_when_the_slug_is_unknown(): void
    {
        $this->get(route('umkm.show', ['slug' => 'pnseafood', 'preview' => 'figma']))->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $category
     */
    private function createBusiness(array $attributes = [], array $category = []): Umkm
    {
        $businessCategory = Category::factory()->umkm()->create(array_replace(['slug' => 'kuliner', 'name' => 'Kuliner'], $category));

        return Umkm::factory()->for($businessCategory)->create(array_replace([
            'name' => 'PNSEAFOOD',
            'slug' => 'pnseafood-tanjungsari-fixture',
            'district' => 'Tanjungsari',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ], $attributes));
    }
}
