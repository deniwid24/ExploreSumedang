<?php

namespace Tests\Feature;

use App\Http\AdminCatalog;
use App\Http\PartnerProfilePhotos;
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

    public function test_dashboard_shows_the_cover_carousel_and_profile_edit_action(): void
    {
        [$owner, $business] = $this->assignment();
        $business->images()->create(['disk' => 'public', 'path' => 'umkms/cover-first.jpg', 'sort_order' => 0]);
        $business->images()->create(['disk' => 'public', 'path' => 'umkms/cover-second.jpg', 'sort_order' => 1]);

        $this->actingAs($owner)->get(route('mitra.dashboard'))
            ->assertOk()
            ->assertSee('data-partner-carousel', false)
            ->assertSee('aria-label="Foto sebelumnya"', false)
            ->assertSee('aria-label="Foto berikutnya"', false)
            ->assertSeeText('Edit Profil Usaha')
            ->assertDontSeeText('Selamat datang!');
    }

    public function test_partner_cover_upload_and_delete_are_limited_to_the_selected_business(): void
    {
        Storage::fake('local');
        [$owner, $business] = $this->assignment();
        [, $otherBusiness] = $this->assignment();
        $this->actingAs($owner);

        $this->get(route('mitra.profile.edit'))->assertOk()
            ->assertSeeText('Foto Sampul Usaha')
            ->assertSeeText('Tentukan Lokasi Usaha')
            ->assertSeeText('Gunakan lokasi perangkat')
            ->assertSeeText('JPG, JPEG, PNG, atau WebP. Maksimal 4 MB per foto.')
            ->assertDontSee('name="category_display"', false)
            ->assertSee('id="category_display"', false)
            ->assertSee('disabled', false)
            ->assertSee('readonly', false)
            ->assertSeeText('Kategori usaha terbit atau arsip dikelola admin.')
            ->assertDontSee('name="category_id"', false)
            ->assertSeeText('Tambah Upload');
        $this->post(route('mitra.profile.photo.store', $business), ['photo' => $this->png()])
            ->assertRedirectToRoute('mitra.profile.edit', ['usaha' => $business->getKey()]);

        $cover = $business->images()->sole();
        Storage::disk('local')->assertExists($cover->path);
        $this->post(route('mitra.profile.photo.cover', [$business, $cover]))->assertRedirect();
        $this->assertSame($cover->getKey(), $business->images()->first()->getKey());
        $this->get(route('mitra.profile.edit'))->assertOk()
            ->assertSeeText('Tambah Foto')
            ->assertSee('data-partner-gallery-carousel', false)
            ->assertSee('data-partner-carousel-indicator', false);

        $secondCover = $business->images()->create([
            'disk' => 'public',
            'path' => 'umkms/cover-second.jpg',
            'sort_order' => 1,
        ]);
        $this->get(route('mitra.profile.edit'))->assertOk()
            ->assertSeeText('1 dari 2')
            ->assertSeeText('Sampul Utama')
            ->assertSee('title="Jadikan sampul utama"', false)
            ->assertSee('title="Hapus foto"', false);
        $this->post(route('mitra.profile.photo.cover', [$business, $secondCover]))->assertRedirect();
        $this->assertSame($secondCover->getKey(), $business->images()->first()->getKey());

        $foreignPath = 'catalog-uploads/00000000-0000-4000-8000-000000000001.jpg';
        Storage::disk('local')->put($foreignPath, 'foreign image');
        $foreignPhoto = $otherBusiness->images()->create(['disk' => 'local', 'path' => $foreignPath]);
        $this->delete(route('mitra.profile.photo.destroy', [$business, $foreignPhoto]))->assertNotFound();
        Storage::disk('local')->assertExists($foreignPath);

        $this->delete(route('mitra.profile.photo.destroy', [$business, $cover]))->assertRedirect();
        Storage::disk('local')->assertMissing($cover->path);
        $this->assertDatabaseMissing('umkm_images', ['id' => $cover->getKey()]);
        $this->assertSame($secondCover->getKey(), $business->images()->first()->getKey());
    }

    public function test_partner_can_upload_replace_and_remove_a_private_profile_photo(): void
    {
        Storage::fake('local');
        $partner = User::factory()->create(['role' => 'mitra']);
        $this->actingAs($partner);

        $this->post(route('mitra.settings.photo.update'), ['photo' => $this->png()])
            ->assertRedirectToRoute('mitra.settings.edit');
        $firstPath = $partner->fresh()->profile_photo_path;
        Storage::disk('local')->assertExists($firstPath);
        $this->get(route('mitra.settings.photo'))->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $settings = $this->get(route('mitra.settings.edit'))->assertOk()
            ->assertSee('data-partner-avatar-open', false)
            ->assertSee('data-partner-avatar-dialog', false)
            ->assertSeeText('Ubah Foto Profil')
            ->assertSeeText('Simpan Foto');
        $this->assertGreaterThanOrEqual(3, substr_count($settings->getContent(), 'src="'.route('mitra.settings.photo').'"'));
        $this->assertSame(1, substr_count($settings->getContent(), 'action="'.route('logout').'"'));
        $settings->assertDontSeeText('Hapus foto profil');

        $oversizedPng = UploadedFile::fake()->createWithContent(
            'too-large.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+pClsAAAAASUVORK5CYII=').str_repeat('0', 2 * 1024 * 1024 + 1),
        );
        $this->postJson(route('mitra.settings.photo.update'), ['photo' => $oversizedPng])
            ->assertUnprocessable()->assertJsonValidationErrors('photo');

        $this->post(route('mitra.settings.photo.update'), ['photo' => $this->png()])
            ->assertRedirectToRoute('mitra.settings.edit');
        $secondPath = $partner->fresh()->profile_photo_path;
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('local')->assertMissing($firstPath);
        Storage::disk('local')->assertExists($secondPath);

        $this->delete(route('mitra.settings.photo.destroy'))->assertRedirectToRoute('mitra.settings.edit');
        $this->assertNull($partner->fresh()->profile_photo_path);
        Storage::disk('local')->assertMissing($secondPath);
        $this->get(route('mitra.settings.edit'))->assertOk()
            ->assertSeeText('Belum ada foto dipilih')
            ->assertSee('data-partner-avatar-open', false);

        $other = User::factory()->create(['role' => 'mitra']);
        $otherPath = app(PartnerProfilePhotos::class)->store($this->png(), (int) $other->getKey());
        $partner->fresh()->forceFill(['profile_photo_path' => $otherPath])->save();
        $this->delete(route('mitra.settings.photo.destroy'))->assertRedirectToRoute('mitra.settings.edit');
        Storage::disk('local')->assertExists($otherPath);
    }

    public function test_partner_help_center_uses_partner_complaint_context_and_only_sidebar_has_logout(): void
    {
        $partner = User::factory()->create(['role' => 'mitra']);
        $this->actingAs($partner);

        $settings = $this->get(route('mitra.settings.edit'))->assertOk()
            ->assertSee(route('mitra.help'), false)
            ->assertSeeText('Pusat Bantuan Mitra');
        $this->assertSame(1, substr_count($settings->getContent(), 'action="'.route('logout').'"'));

        $this->get(route('mitra.help'))->assertOk()
            ->assertSeeText('Pertanyaan yang Sering Diajukan')
            ->assertSeeText('mengunggah dan memilih foto sampul')
            ->assertSeeText('Hubungi Admin');
        $this->post(route('mitra.help.complaints.store'), [
            'full_name' => $partner->name,
            'contact' => $partner->email,
            'category' => 'kuliner',
            'subject' => 'Butuh bantuan mitra',
            'message' => 'Mohon bantu periksa pengaturan usaha saya.',
        ])->assertRedirectToRoute('mitra.help')->assertSessionHas('complaint_status');

        $this->assertDatabaseHas('visitor_complaints', ['category' => 'akun_mitra', 'source' => 'partner', 'status' => 'new']);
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
        $this->assertEqualsWithDelta(-6.12, (float) $business->fresh()->latitude, 0.0000001);
        $this->assertEqualsWithDelta(107.25, (float) $business->fresh()->longitude, 0.0000001);
        $this->assertSame('public-fixture@example.test', $business->fresh()->public_email);
        $this->assertSame('https://wa.me/6281234567890', $business->fresh()->whatsapp_url);
        $this->assertSame(['monday' => ['open' => '09:00', 'close' => '21:00']], $business->fresh()->opening_hours);
    }

    public function test_partner_can_edit_and_clear_submitted_hours_without_losing_existing_schedules(): void
    {
        [$owner, $business] = $this->assignment();
        $business->update(['opening_hours' => [
            'monday' => ['open' => '08:00', 'close' => '17:00'],
            'tuesday' => ['09:00', '16:00'],
            'wednesday' => ['open' => '10:00', 'close' => '17:00'],
            'thursday' => '09:00–17:00',
            'friday' => 'Hubungi pengelola',
            'special' => 'Hubungi pengelola',
        ]]);

        $this->actingAs($owner)->get(route('mitra.profile.edit'))
            ->assertOk()->assertSee('value="08:00"', false)->assertSee('value="17:00"', false)
            ->assertSee('value="09:00"', false)->assertSee('value="16:00"', false)
            ->assertDontSeeText('Jadwal tersimpan');

        $this->patch(route('mitra.profile.update', $business), array_replace($this->profile(), [
            'opening_hours' => ['monday' => null, 'tuesday' => ['closed' => '1']],
        ]))->assertRedirectToRoute('mitra.profile.edit', ['usaha' => $business->getKey()]);

        $this->assertSame([
            'tuesday' => ['closed' => true],
            'wednesday' => ['open' => '10:00', 'close' => '17:00'],
            'thursday' => '09:00–17:00',
            'friday' => 'Hubungi pengelola',
            'special' => 'Hubungi pengelola',
        ], $business->fresh()->opening_hours);
    }

    public function test_partner_schedule_rejects_unknown_days_and_preserves_saved_hours(): void
    {
        [$owner, $business] = $this->assignment();
        $business->update(['opening_hours' => ['monday' => '08:00–17:00']]);
        $fields = array_replace($this->profile(), [
            'opening_hours' => ['monday' => ['open' => '08:00', 'close' => '17:00'], 'holiday' => ['closed' => '1']],
        ]);

        $this->actingAs($owner)->patchJson(route('mitra.profile.update', $business), $fields)
            ->assertUnprocessable()->assertJsonValidationErrors('opening_hours');

        $this->assertSame(['monday' => '08:00–17:00'], $business->fresh()->opening_hours);
    }

    public function test_partner_schedule_has_seven_time_pairs_and_persists_closed_days(): void
    {
        [$owner, $business] = $this->assignment();
        $this->actingAs($owner);

        $page = $this->get(route('mitra.profile.edit'))->assertOk();
        $this->assertSame(14, substr_count($page->getContent(), 'type="time"'));
        foreach (array_keys(AdminCatalog::DAYS) as $day) {
            $page->assertSee('name="opening_hours['.$day.'][open]"', false)
                ->assertSee('name="opening_hours['.$day.'][close]"', false)
                ->assertSee('name="opening_hours['.$day.'][closed]"', false);
        }

        $this->patch(route('mitra.profile.update', $business), array_replace($this->profile(), [
            'opening_hours' => [
                'monday' => ['open' => '08:00', 'close' => '17:00'],
                'tuesday' => ['closed' => '1'],
            ],
        ]))->assertRedirectToRoute('mitra.profile.edit', ['usaha' => $business->getKey()]);

        $this->assertSame([
            'monday' => ['open' => '08:00', 'close' => '17:00'],
            'tuesday' => ['closed' => true],
        ], $business->fresh()->opening_hours);

        $page = $this->get(route('mitra.profile.edit'))->assertOk()
            ->assertSee('value="08:00"', false)
            ->assertSee('value="17:00"', false);
        $this->assertMatchesRegularExpression('/id="hours-tuesday-open"[^>]*disabled/', $page->getContent());
        $this->assertMatchesRegularExpression('/id="hours-tuesday-close"[^>]*disabled/', $page->getContent());
        $this->assertMatchesRegularExpression('/id="hours-tuesday-closed"[^>]*checked/', $page->getContent());
    }

    public function test_partner_can_close_monday_and_sunday_in_one_schedule(): void
    {
        [$owner, $business] = $this->assignment();
        $business->update(['status' => 'published', 'published_at' => now()]);
        $business->category->update(['is_active' => true]);

        $this->actingAs($owner)->patch(route('mitra.profile.update', $business), array_replace($this->profile(), [
            'opening_hours' => [
                'monday' => ['closed' => '1'],
                'tuesday' => ['open' => '08:00', 'close' => '17:00'],
                'wednesday' => ['open' => '08:00', 'close' => '17:00'],
                'thursday' => ['open' => '08:00', 'close' => '17:00'],
                'friday' => ['open' => '08:00', 'close' => '17:00'],
                'saturday' => ['open' => '08:00', 'close' => '17:00'],
                'sunday' => ['closed' => '1'],
            ],
        ]))->assertRedirect();

        $this->assertSame([
            'monday' => ['closed' => true],
            'tuesday' => ['open' => '08:00', 'close' => '17:00'],
            'wednesday' => ['open' => '08:00', 'close' => '17:00'],
            'thursday' => ['open' => '08:00', 'close' => '17:00'],
            'friday' => ['open' => '08:00', 'close' => '17:00'],
            'saturday' => ['open' => '08:00', 'close' => '17:00'],
            'sunday' => ['closed' => true],
        ], $business->fresh()->opening_hours);

        $html = view('components.explore.opening-hours', ['hours' => $business->fresh()->opening_hours])->render();
        $this->assertMatchesRegularExpression('/Senin.*Tutup/s', strip_tags($html));
        $this->assertMatchesRegularExpression('/Minggu.*Tutup/s', strip_tags($html));

    }

    public function test_partner_schedule_requires_both_times_and_rejects_overnight_ranges(): void
    {
        [$owner, $business] = $this->assignment();
        $this->actingAs($owner);

        $this->patchJson(route('mitra.profile.update', $business), array_replace($this->profile(), [
            'opening_hours' => ['monday' => ['open' => '08:00']],
        ]))->assertUnprocessable()->assertJsonValidationErrors('opening_hours.monday.close');

        $this->patchJson(route('mitra.profile.update', $business), array_replace($this->profile(), [
            'opening_hours' => ['monday' => ['open' => '22:00', 'close' => '02:00']],
        ]))->assertUnprocessable()->assertJsonValidationErrors('opening_hours.monday.close');
    }

    public function test_public_opening_hours_displays_closed_days(): void
    {
        $html = view('components.explore.opening-hours', [
            'hours' => ['monday' => ['closed' => true]],
        ])->render();

        $this->assertStringContainsString('Tutup', strip_tags($html));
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

    public function test_partner_trash_is_separate_from_archive_and_restores_only_as_draft(): void
    {
        [$owner, $business] = $this->assignment();
        [$other, $otherBusiness] = $this->assignment();
        $business->forceFill(['status' => 'published', 'published_at' => now()->subMinute()])->save();
        $item = UmkmProduct::factory()->for($business)->create(['name' => 'Menu Uji Sampah', 'status' => 'published']);
        $trash = route('mitra.products.trash', [$business, $item]);
        $restore = route('mitra.products.restore', [$business, $item]);

        $this->actingAs($other)->delete($trash, ['confirm_trash' => '1'])->assertNotFound();
        $this->actingAs($owner)->deleteJson($trash, [])->assertUnprocessable()->assertJsonValidationErrors('confirm_trash');
        $this->assertFalse($item->fresh()->trashed());
        $this->get(route('mitra.products.index'))->assertOk()
            ->assertSee(route('mitra.products.destroy', [$business, $item]), false)
            ->assertSee($trash, false);
        $this->delete(route('mitra.products.destroy', [$business, $item]))->assertRedirect();
        $this->assertSame('archived', $item->fresh()->status);
        $this->assertFalse($item->fresh()->trashed());
        $this->get(route('mitra.products.index', ['status' => 'archived']))->assertOk()->assertSeeText($item->name);
        $this->get(route('mitra.products.index', ['status' => 'trashed']))->assertOk()->assertDontSeeText($item->name);

        $this->delete($trash, ['confirm_trash' => '1'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSoftDeleted($item);
        $this->assertSame('archived', UmkmProduct::withTrashed()->findOrFail($item->id)->status);
        $this->get(route('mitra.products.index', ['status' => 'archived']))->assertOk()->assertDontSeeText($item->name);
        $this->get(route('mitra.products.index', ['status' => 'trashed']))->assertOk()->assertSeeText($item->name)
            ->assertSee($restore, false)->assertSeeText('Pulihkan sebagai draf');
        $this->get(route('umkm.show', $business->slug))->assertOk()->assertDontSeeText($item->name);
        $this->get(route('product-image.show', $item))->assertNotFound();

        $this->actingAs($other)->patch($restore)->assertNotFound();
        $this->patch(route('mitra.products.restore', [$otherBusiness, $item]))->assertNotFound();
        $this->assertSoftDeleted($item);
        $this->actingAs($owner)->patch($restore)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('draft', $item->fresh()->status);
        $this->assertFalse($item->fresh()->trashed());
        $this->get(route('umkm.show', $business->slug))->assertOk()->assertDontSeeText($item->name);
    }

    public function test_partner_cannot_change_business_category_and_admin_counts_real_products(): void
    {
        [$owner, $business] = $this->assignment();
        $category = Category::factory()->umkm()->create(['slug' => 'kerajinan']);
        $originalCategoryId = $business->category_id;
        $this->actingAs($owner)->patch(route('mitra.profile.update', $business), $this->profile() + ['category_id' => $category->id])
            ->assertRedirect()->assertSessionHasErrors('category_id');
        $this->assertSame($originalCategoryId, $business->fresh()->category_id);
        $business->forceFill(['status' => 'published', 'published_at' => now()->subMinute()])->save();
        $this->patchJson(route('mitra.profile.update', $business), $this->profile() + ['category_id' => $this->culinary()->id])
            ->assertUnprocessable()->assertJsonValidationErrors('category_id');
        $this->assertSame($originalCategoryId, $business->fresh()->category_id);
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
            'contact_phone' => '0812 3456 7890', 'contact_email' => 'public-fixture@example.test',
            'opening_hours' => ['monday' => ['open' => '09:00', 'close' => '21:00']],
        ];
    }
}
