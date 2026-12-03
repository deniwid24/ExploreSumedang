<?php

namespace Tests\MySql;

use App\Models\Category;
use App\Models\PartnerApplication;
use App\Models\Umkm;
use App\Models\UmkmProduct;
use App\Models\User;
use App\Models\VisitorReview;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\UsesMySqlSchema;
use Tests\MySqlTestCase;

class MySqlPartnerWorkspaceTest extends MySqlTestCase
{
    use UsesMySqlSchema;

    public function test_guarded_mysql_bino_filters_public_menu_budget_and_approved_rating(): void
    {
        config(['bino.enabled' => false]);
        Http::preventStrayRequests();
        $category = Category::factory()->umkm()->create(['slug' => 'kuliner']);
        $business = Umkm::factory()->for($category)->create([
            'name' => 'Warung Bino MySQL', 'status' => 'published', 'published_at' => now()->subMinute(),
            'address' => 'Jalan Gunung Sari',
        ]);
        VisitorReview::factory()->approved()->for($business)->create(['rating' => 5]);
        VisitorReview::factory()->for($business)->create(['rating' => 1]);
        UmkmProduct::factory()->for($business)->create([
            'name' => 'Tahu Kacang', 'status' => 'published', 'is_available' => true, 'price_rupiah' => 10000,
        ]);
        UmkmProduct::factory()->for($business)->create([
            'name' => 'Tahu Mahal', 'status' => 'published', 'is_available' => true, 'price_rupiah' => 50000,
        ]);

        $this->postJson(route('bino-ai.ask'), ['message' => 'Cari kuliner tahu Gunung Sari rating 4 anggaran: 20000'])
            ->assertOk()->assertJsonPath('source', 'catalog')->assertJsonCount(1, 'cards')
            ->assertJsonPath('cards.0.id', 'umkm:'.$business->id)
            ->assertJsonPath('cards.0.reviewCount', 1)
            ->assertJsonCount(1, 'cards.0.menu')->assertJsonPath('cards.0.menu.0.name', 'Tahu Kacang');
        Http::assertNothingSent();
    }

    public function test_guarded_mysql_applies_partner_ownership_product_publication_and_rupiah_schema(): void
    {
        $category = Category::factory()->umkm()->create(['slug' => 'kuliner']);
        $owner = User::factory()->create(['role' => 'mitra']);
        $business = Umkm::factory()->for($category)->create(['owner_id' => $owner->id, 'status' => 'draft']);
        PartnerApplication::factory()->for($owner)->for($category)->create([
            'status' => 'approved', 'approved_umkm_id' => $business->id, 'terms_version' => 'mysql-test',
        ]);
        $other = User::factory()->create(['role' => 'mitra']);
        $this->actingAs($other)->get(route('mitra.products.create', $business))->assertNotFound();

        $input = [
            'name' => 'Menu%_MySQL', 'price_rupiah' => '4294967295', 'unit' => 'porsi',
            'kind' => 'food', 'status' => 'published', 'is_available' => '0',
        ];
        $this->actingAs($owner)->post(route('mitra.products.store', $business), $input)->assertRedirect()->assertSessionHasNoErrors();
        $product = $business->products()->sole();
        $this->assertSame(4294967295, $product->price_rupiah);
        $this->assertFalse($product->is_available);
        UmkmProduct::factory()->for($business)->create(['name' => 'MenuXYMySQL']);
        $this->get(route('mitra.products.index', ['q' => 'Menu%_']))->assertOk()->assertSeeText('Menu%_MySQL')->assertDontSeeText('MenuXYMySQL');
        $this->get(route('umkm.show', $business->slug))->assertNotFound();
        $business->forceFill(['status' => 'published', 'published_at' => now()->subMinute()])->save();
        $this->get(route('umkm.show', $business->slug))->assertOk()->assertSeeText('Menu%_MySQL')->assertDontSeeText('MenuXYMySQL');
        $this->delete(route('mitra.products.destroy', [$business, $product]))->assertRedirect();
        $this->assertSame('archived', $product->fresh()->status);
    }
}
