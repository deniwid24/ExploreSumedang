<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\PartnerApplication;
use App\Models\Umkm;
use App\Models\UmkmProduct;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class PartnerWorkspaceTest extends TestCase
{
    use UsesIsolatedDatabase;

    public function test_operational_routes_require_the_active_approved_owner(): void
    {
        [$owner, $business] = $this->assignment();
        [$other, $otherBusiness] = $this->assignment();
        $item = UmkmProduct::factory()->for($business)->create();
        $this->get(route('mitra.dashboard'))->assertRedirectToRoute('login');
        $this->get(route('mitra.products.photo', [$business, $item]))->assertRedirectToRoute('login');

        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('mitra.dashboard'))->assertForbidden();
        foreach (['pending', 'rejected'] as $status) {
            $candidate = PartnerApplication::factory()->create(['status' => $status, 'terms_version' => 'tests']);
            $this->actingAs($candidate->user)->get(route('mitra.profile.edit'))->assertForbidden();
            $this->post(route('mitra.products.store', $business), $this->product())->assertForbidden();
        }
        $this->actingAs($other)->get(route('mitra.profile.edit', ['usaha' => $business->getKey()]))->assertNotFound();
        $this->patch(route('mitra.profile.update', $business), $this->profile())->assertNotFound();
        $this->post(route('mitra.products.store', $business), $this->product())->assertNotFound();
        $this->patch(route('mitra.products.update', [$otherBusiness, $item]), $this->product())->assertNotFound();
        $this->delete(route('mitra.products.destroy', [$otherBusiness, $item]))->assertNotFound();
        $this->get(route('mitra.products.photo', [$otherBusiness, $item]))->assertNotFound();
        $this->assertSame('draft', $item->fresh()->status);

        PartnerApplication::query()->where('approved_umkm_id', $business->getKey())->update(['status' => 'rejected']);
        $this->actingAs($owner)->get(route('mitra.dashboard'))->assertOk()->assertSeeText('Belum ada usaha yang ditetapkan');
        $this->post(route('mitra.products.store', $business), $this->product())->assertNotFound();
    }

    public function test_partner_edits_only_approved_business_and_manages_private_gallery_and_cover(): void
    {
        Storage::fake('local');
        [$owner, $business] = $this->assignment();
        [, $other] = $this->assignment();
        $this->actingAs($owner);
        $this->patchJson(route('mitra.profile.update', $business), $this->profile() + ['status' => 'published', 'owner_id' => $other->owner_id])
            ->assertUnprocessable()->assertJsonValidationErrors(['status', 'owner_id']);
        $this->patchJson(route('mitra.profile.update', $business), $this->profile() + ['latitude' => '-6.123'])
            ->assertUnprocessable()->assertJsonValidationErrors('longitude');
        $invalid = UploadedFile::fake()->createWithContent('invalid.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');
        $this->patchJson(route('mitra.profile.update', $business), $this->profile() + ['photo' => $invalid])
            ->assertUnprocessable()->assertJsonValidationErrors('photo');

        $this->patch(route('mitra.profile.update', $business), $this->profile() + ['photo' => $this->png()])->assertRedirect();
        $first = $business->images()->sole();
        $this->patch(route('mitra.profile.update', $business), $this->profile() + [
            'photo' => $this->png(), 'make_cover' => '1', 'latitude' => '-6.12', 'longitude' => '107.25',
        ])->assertRedirect();
        $cover = $business->images()->first();
        $this->assertNotSame($first->getKey(), $cover->getKey());
        Storage::disk('local')->assertExists($cover->path);
        $this->get(route('mitra.profile.photo', [$business, $cover]))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('catalog-image.show', ['collection' => 'umkm', 'image' => $cover]))->assertNotFound();
        $this->post(route('mitra.profile.photo.cover', [$business, $first]))->assertRedirect();
        $this->assertSame($first->getKey(), $business->images()->first()->getKey());
        $this->delete(route('mitra.profile.photo.destroy', [$business, $cover]))->assertRedirect();
        Storage::disk('local')->assertMissing($cover->path);

        $this->assertSame('draft', $business->fresh()->status);
        $this->assertSame('public-fixture@example.test', $business->fresh()->public_email);
        $this->assertSame('https://wa.me/6281234567890', $business->fresh()->whatsapp_url);
        $this->assertSame(['monday' => '09:00–21:00'], $business->fresh()->opening_hours);
    }

    public function test_partner_can_edit_and_clear_submitted_hours_without_losing_existing_schedules(): void
    {
        [$owner, $business] = $this->assignment();
        $business->update(['opening_hours' => [
            'monday' => ['open' => '08:00', 'close' => '17:00'],
            'tuesday' => ['09:00', '16:00'],
            'wednesday' => ['open' => '10:00', 'close' => '17:00'],
            'special' => 'Hubungi pengelola',
        ]]);

        $this->actingAs($owner)->get(route('mitra.profile.edit'))
            ->assertOk()->assertSee('value="08:00–17:00"', false)->assertSee('value="09:00–16:00"', false);

        $this->patch(route('mitra.profile.update', $business), array_replace($this->profile(), [
            'opening_hours' => ['monday' => null, 'tuesday' => 'Tutup'],
        ]))->assertRedirectToRoute('mitra.profile.edit', ['usaha' => $business->getKey()]);

        $this->assertSame([
            'tuesday' => 'Tutup',
            'wednesday' => ['open' => '10:00', 'close' => '17:00'],
            'special' => 'Hubungi pengelola',
        ], $business->fresh()->opening_hours);
    }

    public function test_partner_schedule_rejects_unknown_days_and_preserves_saved_hours(): void
    {
        [$owner, $business] = $this->assignment();
        $business->update(['opening_hours' => ['monday' => '08:00–17:00']]);
        $fields = array_replace($this->profile(), [
            'opening_hours' => ['monday' => str_repeat('a', 121), 'holiday' => 'Tutup'],
        ]);

        $this->actingAs($owner)->patchJson(route('mitra.profile.update', $business), $fields)
            ->assertUnprocessable()->assertJsonValidationErrors(['opening_hours', 'opening_hours.monday']);

        $this->assertSame(['monday' => '08:00–17:00'], $business->fresh()->opening_hours);
    }

    public function test_product_crud_and_public_media_respect_both_publication_layers_and_availability(): void
    {
        Storage::fake('local');
        [$owner, $business] = $this->assignment();
        $this->actingAs($owner);
        $url = route('mitra.products.store', $business);
        $input = $this->product();
        $this->postJson($url, array_replace($input, ['price_rupiah' => '2.50', 'umkm_id' => $business->getKey(), 'path' => 'private']))
            ->assertUnprocessable()->assertJsonValidationErrors(['price_rupiah', 'umkm_id', 'path']);
        $this->post($url, $input + ['photo' => $this->png()])->assertRedirect();
        $item = $business->products()->sole();
        Storage::disk('local')->assertExists($item->photo_path);

        $this->get(route('mitra.products.index', ['q' => 'Menu_%', 'availability' => '0']))->assertOk()->assertSeeText($item->name);
        $this->get(route('mitra.products.edit', [$business, $item]))->assertOk();
        $this->get(route('mitra.products.photo', [$business, $item]))->assertOk();
        $publicPhoto = route('product-image.show', $item);
        $this->get($publicPhoto)->assertNotFound();
        $this->get(route('umkm.show', $business->slug))->assertNotFound();

        $business->forceFill(['status' => 'published', 'published_at' => now()->subMinute()])->save();
        $hidden = UmkmProduct::factory()->for($business)->create(['name' => 'Nama produk draf privat']);
        $this->get(route('umkm.show', $business->slug))->assertOk()->assertSeeText($item->name)
            ->assertSeeText('Rp 12.500')->assertSeeText('Tidak tersedia')->assertDontSeeText($hidden->name)
            ->assertDontSee('<script>contoh</script>', false);
        $this->get($publicPhoto)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('product-image.show', $hidden))->assertNotFound();

        $old = $item->photo_path;
        $this->patch(route('mitra.products.update', [$business, $item]), array_replace($input, ['name' => 'Nama diperbarui', 'is_available' => '1'])
            + ['photo' => $this->png()])->assertRedirect();
        Storage::disk('local')->assertMissing($old);
        Storage::disk('local')->assertExists($item->fresh()->photo_path);
        $this->assertTrue($item->fresh()->is_available);
        $this->assertSame('published', $item->fresh()->status);
        $this->delete(route('mitra.products.destroy', [$business, $item]))->assertRedirect();
        $this->assertSame('archived', $item->fresh()->status);
        $this->get($publicPhoto)->assertNotFound();
        $this->get(route('umkm.show', $business->slug))->assertOk()->assertDontSeeText('Nama diperbarui');
        $this->get(route('mitra.products.index', ['status' => 'archived']))->assertOk()->assertSeeText('Nama diperbarui');
    }

    public function test_partner_cannot_change_category_of_published_business_and_admin_counts_real_products(): void
    {
        [$owner, $business] = $this->assignment();
        $category = Category::factory()->umkm()->create(['slug' => 'kerajinan']);
        $this->actingAs($owner)->patch(route('mitra.profile.update', $business), $this->profile() + ['category_id' => $category->id])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($category->id, $business->fresh()->category_id);
        $business->forceFill(['status' => 'published', 'published_at' => now()->subMinute()])->save();
        $this->patchJson(route('mitra.profile.update', $business), $this->profile() + ['category_id' => $this->culinary()->id])
            ->assertUnprocessable()->assertJsonValidationErrors('category_id');
        UmkmProduct::factory()->for($business)->create(['status' => 'published']);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('admin.dashboard'))->assertOk()
            ->assertSeeText('Produk dan menu')->assertViewHas('products', fn ($totals): bool => (int) $totals->get('published') === 1);
    }

    public function test_suspended_partner_loses_an_active_session_and_cannot_reach_owner_operations(): void
    {
        [$owner, $business] = $this->assignment();
        $first = $this->post(route('login.store'), ['email' => $owner->email, 'password' => 'password'])->assertRedirectToRoute('dashboard');
        $cookieName = config('session.cookie');
        $session = $first->getCookie($cookieName)->getValue();
        Auth::forgetGuards();
        session()->flush();
        $this->withCookie($cookieName, $session)->get(route('mitra.products.create', $business))->assertOk();

        $owner->forceFill(['partner_suspended_at' => now()])->save();
        Auth::forgetGuards();
        session()->flush();
        $this->withCookie($cookieName, $session)->get(route('mitra.dashboard'))->assertRedirectToRoute('login');
        $this->withCookie($cookieName, $session)->post(route('mitra.products.store', $business), $this->product())->assertRedirectToRoute('login');
        $this->assertDatabaseCount('umkm_products', 0);
    }

    public function test_partner_can_update_own_name_and_password_and_revoke_a_previous_session(): void
    {
        [$owner] = $this->assignment();
        $cookieName = config('session.cookie');
        $credentials = ['email' => $owner->email, 'password' => 'password', 'remember' => '1'];
        $first = $this->post(route('login.store'), $credentials)->assertRedirectToRoute('dashboard')->getCookie($cookieName)->getValue();
        Auth::forgetGuards();
        session()->flush();
        $second = $this->post(route('login.store'), $credentials)->assertRedirectToRoute('dashboard')->getCookie($cookieName)->getValue();
        $this->assertNotSame($first, $second);
        $this->withCookie($cookieName, $second)->patchJson(route('mitra.settings.update'), ['name' => 'Uji', 'role' => 'admin', 'email' => 'other@example.test'])
            ->assertUnprocessable()->assertJsonValidationErrors(['role', 'email']);
        $this->patch(route('mitra.settings.update'), ['name' => 'Mitra Baru'])->assertRedirectToRoute('mitra.settings.edit');
        $input = ['password' => 'New valid QA password', 'password_confirmation' => 'New valid QA password'];
        $this->patchJson(route('mitra.settings.password'), $input + ['current_password' => 'wrong'])->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $response = $this->patch(route('mitra.settings.password'), $input + ['current_password' => 'password'])->assertRedirectToRoute('mitra.settings.edit');
        $replacement = $response->getCookie($cookieName)->getValue();
        $this->assertNotSame($second, $replacement);
        $this->assertTrue(Hash::check($input['password'], $owner->fresh()->password));
        $this->assertSame('mitra', $owner->fresh()->role);

        Auth::forgetGuards();
        session()->flush();
        $this->withCookie($cookieName, $first)->get(route('mitra.settings.edit'))->assertRedirectToRoute('login');
        Auth::forgetGuards();
        session()->flush();
        $this->withCookie($cookieName, $replacement)->get(route('mitra.settings.edit'))->assertOk()->assertSeeText('Mitra Baru');
    }

    public function test_profile_and_product_mutations_protect_csrf(): void
    {
        [$owner, $business] = $this->assignment();
        $this->actingAs($owner);
        $this->app->instance(PreventRequestForgery::class, new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
        $this->post(route('mitra.products.store', $business), $this->product())->assertStatus(419);
        $this->patch(route('mitra.profile.update', $business), $this->profile())->assertStatus(419);
        $this->assertDatabaseCount('umkm_products', 0);
    }

    /** @return array{User, Umkm} */
    private function assignment(): array
    {
        $user = User::factory()->create(['role' => 'mitra']);
        $business = Umkm::factory()->for($this->culinary())->create(['owner_id' => $user->getKey(), 'status' => 'draft']);
        PartnerApplication::factory()->for($user)->for($business->category)->create([
            'status' => 'approved', 'approved_umkm_id' => $business->getKey(), 'terms_version' => 'tests',
        ]);

        return [$user, $business];
    }

    private function culinary(): Category
    {
        return Category::query()->firstWhere('slug', 'kuliner') ?? Category::factory()->umkm()->create(['slug' => 'kuliner']);
    }

    private function png(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('foto.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+pClsAAAAASUVORK5CYII='));
    }

    /** @return array<string, mixed> */
    private function product(): array
    {
        return [
            'name' => 'Menu_% QA', 'description' => '<script>contoh</script>', 'price_rupiah' => '12500',
            'unit' => 'porsi', 'kind' => 'food', 'status' => 'published', 'is_available' => '0',
        ];
    }

    /** @return array<string, mixed> */
    private function profile(): array
    {
        return [
            'name' => 'Usaha QA', 'description' => 'Deskripsi QA', 'address' => 'Alamat QA', 'district' => 'Kecamatan QA',
            'contact_phone' => '0812 3456 7890', 'contact_email' => 'public-fixture@example.test', 'opening_hours' => ['monday' => '09:00–21:00'],
        ];
    }
}
