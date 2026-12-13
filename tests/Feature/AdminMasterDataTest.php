<?php

namespace Tests\Feature;

use App\Http\PartnerRegistration;
use App\Models\Category;
use App\Models\Destination;
use App\Models\PartnerApplication;
use App\Models\Umkm;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class AdminMasterDataTest extends TestCase
{
    use UsesIsolatedDatabase;

    public function test_guest_and_non_admin_roles_cannot_read_or_mutate_admin_master_data(): void
    {
        $category = Category::factory()->destination()->create();
        $destination = Destination::factory()->for($category)->create();

        $this->get(route('admin.destinations.index'))->assertRedirectToRoute('admin.login');
        $this->delete(route('admin.destinations.destroy', $destination))->assertRedirectToRoute('admin.login');

        foreach (['user', 'mitra'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            foreach (['admin.dashboard', 'admin.destinations.index', 'admin.umkms.index', 'admin.categories.index'] as $route) {
                $this->get(route($route))->assertForbidden();
            }
            $this->get(route('admin.destinations.show', $destination))->assertForbidden();
            $this->post(route('admin.destinations.store'), $this->fields($category))->assertForbidden();
            $this->patch(route('admin.destinations.update', $destination), $this->fields($category))->assertForbidden();
            $this->delete(route('admin.destinations.destroy', $destination))->assertForbidden();
        }

        $this->assertDatabaseCount('destinations', 1);
        $this->assertNotSoftDeleted($destination);
    }

    public function test_admin_mutations_keep_csrf_protection(): void
    {
        $this->signIn();
        $this->app->instance(PreventRequestForgery::class, new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
        $category = Category::factory()->create();
        $this->delete(route('admin.categories.destroy', $category))->assertStatus(419);
        $this->assertModelExists($category);
    }

    public function test_dashboard_counts_actual_roles_applications_and_publication_states(): void
    {
        $this->signIn();
        $category = Category::factory()->destination()->create();
        $inactive = Category::factory()->destination()->create(['is_active' => false]);
        Destination::factory()->for($category)->create(['status' => 'published', 'published_at' => now()->subMinute()]);
        Destination::factory()->for($inactive)->create(['status' => 'published', 'published_at' => now()->subMinute()]);
        Destination::factory()->for($category)->create()->delete();
        Umkm::factory()->create(['status' => 'archived']);
        User::factory()->create(['role' => 'mitra']);
        PartnerApplication::factory()->create(['terms_version' => 'qa-terms']);

        $response = $this->get(route('admin.dashboard'))->assertOk()
            ->assertViewHas('visibleDestinations', 1)
            ->assertViewHas('partners', 1)
            ->assertViewHas('pendingApplications', 1)
            ->assertSeeText('Belum ada rating');

        $this->assertSame(['published' => 2], $response->viewData('destinations')->all());
        $this->assertSame(['archived' => 1], $response->viewData('businesses')->all());
    }

    #[TestWith(['destinations', 'wisata.show'])]
    #[TestWith(['umkms', 'umkm.show'])]
    #[TestWith(['umkms', 'umkm.show', 'oleh-oleh'])]
    public function test_admin_can_create_edit_publish_archive_and_soft_delete_catalog_records(string $collection, string $publicRoute, ?string $variant = null): void
    {
        $admin = $this->signIn();
        $isDestination = $collection === 'destinations';
        $categoryFactory = $isDestination ? Category::factory()->destination() : Category::factory()->umkm();
        $category = $categoryFactory->create($variant === null ? [] : ['slug' => $variant]);
        $fields = $this->fields($category) + ($isDestination ? ['ticket_price' => '12000.50'] : ['website_url' => 'https://example.test']);
        $model = $isDestination ? Destination::class : Umkm::class;
        $route = 'admin.'.$collection;
        $indexParameters = $variant === null ? [] : ['category' => $variant];

        $this->get(route($route.'.create', $indexParameters))->assertOk()->assertSeeText('Tambah');
        $created = $this->post(route($route.'.store', $indexParameters), $fields);
        $record = $model::query()->sole();
        $recordParameters = ['record' => $record] + $indexParameters;
        $created->assertRedirectToRoute($route.'.show', $recordParameters);
        $this->assertSame('draft', $record->status);
        $this->assertNull($record->published_at);
        $this->assertEquals($isDestination ? $admin->id : null, $isDestination ? $record->created_by : $record->owner_id);
        $this->get(route($publicRoute, $record->slug))->assertNotFound();
        $this->get(route($route.'.edit', $recordParameters))->assertOk()->assertSee('08:00–17:00');

        $this->patch(route($route.'.update', $recordParameters), array_replace($fields, ['status' => 'published', 'name' => 'Nama berubah']))
            ->assertRedirectToRoute($route.'.show', $recordParameters);
        $this->assertNotNull($record->fresh()->published_at);
        $this->get(route($route.'.show', $recordParameters))->assertOk()->assertSeeText('Nama berubah');
        $this->get(route($publicRoute, $record->slug))->assertOk()->assertSeeText('Nama berubah');

        $this->patch(route($route.'.update', $recordParameters), array_replace($fields, ['status' => 'archived']))->assertRedirect();
        $this->assertNull($record->fresh()->published_at);
        $this->get(route($publicRoute, $record->slug))->assertNotFound();
        $this->delete(route($route.'.destroy', $recordParameters))->assertRedirectToRoute($route.'.index', $indexParameters);
        $this->assertSoftDeleted($record);
        $this->get(route($route.'.show', $recordParameters))->assertNotFound();
        $this->postJson(route($route.'.store', $indexParameters), $fields)->assertUnprocessable()->assertJsonValidationErrors('slug');
    }

    public function test_culinary_and_craft_variants_scope_listing_child_actions_and_categories(): void
    {
        $this->signIn();
        $culinary = Category::factory()->umkm()->create(['slug' => 'kuliner']);
        $craft = Category::factory()->umkm()->create(['slug' => 'kerajinan']);
        $culinaryBusiness = Umkm::factory()->for($culinary)->create(['name' => 'Kedai Coba']);
        $craftBusiness = Umkm::factory()->for($craft)->create(['name' => 'Kriya Coba']);

        $this->get(route('admin.umkms.index', ['category' => 'kuliner']))
            ->assertOk()->assertSeeText('Kedai Coba')->assertDontSeeText('Kriya Coba');
        $this->get(route('admin.umkms.index', ['category' => 'kerajinan']))
            ->assertOk()->assertSeeText('Kriya Coba')->assertDontSeeText('Kedai Coba');
        $this->get(route('admin.umkms.show', ['record' => $craftBusiness, 'category' => 'kuliner']))->assertNotFound();
        $this->delete(route('admin.umkms.destroy', ['record' => $culinaryBusiness, 'category' => 'kerajinan']))->assertNotFound();
        $this->postJson(route('admin.umkms.store', ['category' => 'kuliner']), $this->fields($craft))
            ->assertUnprocessable()->assertJsonValidationErrors('category_id');
        $this->assertNotSoftDeleted($culinaryBusiness);
        $this->assertDatabaseCount('umkms', 2);
    }

    public function test_catalog_validation_enforces_type_coordinates_status_and_server_owned_fields(): void
    {
        $this->signIn();
        $category = Category::factory()->umkm()->create();
        $this->postJson(route('admin.destinations.store'), array_replace($this->fields($category), [
            'latitude' => '-91', 'longitude' => null, 'status' => 'approved', 'owner_id' => 7,
            'created_by' => 9, 'published_at' => '2030-01-01', 'disk' => 'public', 'path' => 'chosen.png',
        ]))->assertUnprocessable()->assertJsonValidationErrors([
            'category_id', 'latitude', 'longitude', 'status', 'owner_id', 'created_by', 'published_at', 'disk', 'path',
        ]);
        $this->assertDatabaseCount('destinations', 0);
    }

    #[TestWith(['kuliner', 'Kuliner'])]
    #[TestWith(['oleh-oleh', 'Oleh-Oleh'])]
    #[TestWith(['kerajinan', 'Kerajinan'])]
    public function test_admin_category_menu_keeps_listing_search_and_editor_scoped(string $slug, string $label): void
    {
        $this->signIn();
        $category = Category::factory()->umkm()->create(['slug' => $slug, 'name' => $label]);
        $other = Category::factory()->umkm()->create(['slug' => 'jasa-lokal', 'name' => 'Jasa Lokal']);
        $record = Umkm::factory()->for($category)->create(['name' => 'Pencarian tepat']);
        $outside = Umkm::factory()->for($other)->create(['name' => 'Pencarian di luar kategori']);
        $url = route('admin.umkms.index', ['category' => $slug]);

        $response = $this->get(route('admin.umkms.index', ['category' => $slug, 'q' => 'Pencarian']))->assertOk()
            ->assertSeeText('Data '.$label)->assertSeeText($record->name)->assertDontSeeText($outside->name)
            ->assertSeeText('Semua UMKM');
        $this->assertMatchesRegularExpression('~href="'.preg_quote($url, '~').'"\s+aria-current="page"~', $response->getContent());
        $this->get(route('admin.umkms.index'))->assertOk()->assertSeeText($record->name)->assertSeeText($outside->name);
        $this->get(route('admin.umkms.show', $outside))->assertOk()->assertSeeText($outside->name);
        $this->get(route('admin.umkms.create', ['category' => $slug]))->assertOk()
            ->assertSeeText('Tambah '.$label)->assertDontSeeText($other->name);
        $this->get(route('admin.umkms.edit', ['record' => $record, 'category' => $slug]))->assertOk()
            ->assertSeeText('Edit '.$label)
            ->assertSee('href="'.$url.'">Data '.$label.'</a>', false);
        $this->get(route('admin.umkms.edit', ['record' => $outside, 'category' => $slug]))->assertNotFound();
        $this->postJson(route('admin.umkms.store', ['category' => $slug]), $this->fields($other))
            ->assertUnprocessable()->assertJsonValidationErrors('category_id');
    }

    public function test_literal_search_escapes_wildcards_and_retains_filters_during_pagination(): void
    {
        $this->signIn();
        $category = Category::factory()->destination()->create();
        Destination::factory()->count(7)->for($category)->sequence(fn ($sequence) => ['name' => 'Jalur 100%_A '.$sequence->index])->create();
        Destination::factory()->for($category)->create(['name' => 'Jalur 1000ZA tanpa persen']);

        $filters = ['q' => '100%_A', 'status' => 'draft', 'category_id' => $category->id];
        $response = $this->get(route('admin.destinations.index', $filters))->assertOk()
            ->assertSeeText('Menampilkan 7 entri')->assertDontSee('tanpa persen');
        $paginator = $response->viewData('records');
        $this->assertCount(6, $paginator->items());
        $this->assertStringContainsString('q=100%25_A', $paginator->nextPageUrl());
        $this->assertStringContainsString('status=draft', $paginator->nextPageUrl());
        $this->get($paginator->nextPageUrl())->assertOk()->assertSeeText('Menampilkan 7–7 dari 7 entri');
    }

    public function test_managed_photos_are_private_until_publication_and_delete_after_commit(): void
    {
        Storage::fake('local');
        $this->signIn();
        $category = Category::factory()->destination()->create();
        $fields = $this->fields($category);
        $this->post(route('admin.destinations.store'), $fields + ['photo' => $this->png(), 'photo_alt' => 'Foto QA'])
            ->assertRedirect();

        $record = Destination::query()->sole();
        $photo = $record->images()->sole();
        $this->assertSame('local', $photo->disk);
        $this->assertTrue($photo->isManagedUpload());
        $this->assertSame('Foto QA', $photo->alt_text);
        Storage::disk('local')->assertExists($photo->path);
        $this->get($photo->public_url)->assertNotFound();

        $preview = ['record' => $record->id, 'image' => $photo->id];
        $this->get(route('admin.destinations.photo', $preview))->assertOk()->assertHeader('Content-Type', 'image/png');
        $other = Destination::factory()->for($category)->create();
        $this->get(route('admin.destinations.photo', ['record' => $other, 'image' => $photo]))->assertNotFound();
        $this->delete(route('admin.destinations.photo.destroy', ['record' => $other, 'image' => $photo]))->assertNotFound();
        Storage::disk('local')->assertExists($photo->path);

        $this->patch(route('admin.destinations.update', $record), array_replace($fields, ['status' => 'published']))->assertRedirect();
        $this->get($photo->public_url)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->patch(route('admin.destinations.update', $record), array_replace($fields, ['status' => 'archived']))->assertRedirect();
        $this->get($photo->public_url)->assertNotFound();
        $this->delete(route('admin.destinations.photo.destroy', $preview))->assertRedirectToRoute('admin.destinations.edit', $record);
        $this->assertModelMissing($photo);
        Storage::disk('local')->assertMissing($photo->path);
        $this->get($photo->public_url)->assertNotFound();
    }

    public function test_upload_rejects_svg_and_cleans_uncommitted_files(): void
    {
        Storage::fake('local');
        $this->signIn();
        $category = Category::factory()->destination()->create(['is_active' => false]);
        $fields = $this->fields($category);
        $svg = UploadedFile::fake()->createWithContent('icon.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');

        $this->postJson(route('admin.destinations.store'), $fields + ['photo' => $svg])
            ->assertUnprocessable()->assertJsonValidationErrors('photo');
        $this->postJson(route('admin.destinations.store'), array_replace($fields, ['status' => 'published', 'photo' => $this->png()]))
            ->assertUnprocessable()->assertJsonValidationErrors('category_id');
        $this->assertDatabaseCount('destinations', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_failed_storage_write_leaves_no_catalog_record_and_attempts_file_cleanup(): void
    {
        $this->signIn();
        $category = Category::factory()->destination()->create();
        $disk = Mockery::mock(FilesystemAdapter::class);
        $name = null;
        $disk->shouldReceive('putFileAs')->once()->andReturnUsing(function (string $directory, UploadedFile $file, string $filename) use (&$name): false {
            $name = $directory.'/'.$filename;

            return false;
        });
        $disk->shouldReceive('delete')->once()->withArgs(function (string $path) use (&$name): bool {
            return $path === $name && str_starts_with($path, 'catalog-uploads/');
        })
            ->andReturnTrue();
        Storage::shouldReceive('disk')->with('local')->andReturn($disk);

        $this->postJson(route('admin.destinations.store'), $this->fields($category) + ['photo' => $this->png()])
            ->assertServiceUnavailable();
        $this->assertDatabaseCount('destinations', 0);
    }

    public function test_categories_validate_unique_slugs_and_allow_unused_non_core_crud(): void
    {
        $this->signIn();
        $fields = ['name' => 'Kategori QA', 'slug' => 'kategori-qa', 'type' => 'umkm', 'sort_order' => 2, 'is_active' => '1'];
        $this->get(route('admin.categories.create'))->assertOk()->assertSeeText('Tambah Kategori');
        $this->post(route('admin.categories.store'), $fields)->assertRedirect();
        $category = Category::query()->sole();
        $this->postJson(route('admin.categories.store'), $fields)->assertUnprocessable()->assertJsonValidationErrors('slug');
        $this->postJson(route('admin.categories.store'), array_replace($fields, ['slug' => 'kuliner', 'type' => 'destination']))
            ->assertUnprocessable()->assertJsonValidationErrors('type');
        $this->get(route('admin.categories.edit', $category))->assertOk()->assertSeeText('Edit Kategori');
        $this->patch(route('admin.categories.update', $category), array_replace($fields, ['name' => 'Kategori baru', 'is_active' => '0']))
            ->assertRedirectToRoute('admin.categories.show', $category);
        $this->assertFalse($category->fresh()->is_active);
        $this->get(route('admin.categories.show', $category))->assertOk()->assertSeeText('Kategori baru');
        $this->delete(route('admin.categories.destroy', $category))->assertRedirectToRoute('admin.categories.index');
        $this->assertModelMissing($category);
    }

    public function test_category_cannot_be_deleted_when_used_by_trashed_entries_or_pending_applications(): void
    {
        $this->signIn();
        $archivedCategory = Category::factory()->destination()->create();
        Destination::factory()->for($archivedCategory)->create()->delete();
        $category = Category::factory()->umkm()->create();
        PartnerApplication::factory()->for($category)->create(['terms_version' => 'qa-terms']);
        $businessCategory = Category::factory()->umkm()->create();
        Umkm::factory()->for($businessCategory)->create()->delete();

        foreach ([$archivedCategory, $category, $businessCategory] as $referenced) {
            $this->delete(route('admin.categories.destroy', $referenced))->assertSessionHasErrors('category');
            $this->assertModelExists($referenced);
        }
        $response = $this->get(route('admin.categories.index', ['usage' => 'used']))->assertOk();
        $this->assertSame(3, $response->viewData('categories')->total());
    }

    public function test_core_category_cannot_be_rekeyed_but_can_be_deactivated(): void
    {
        $this->signIn();
        $category = Category::factory()->umkm()->create(['slug' => 'kuliner']);
        $business = Umkm::factory()->for($category)->create(['status' => 'published', 'published_at' => now()->subMinute()]);
        $fields = ['name' => $category->name, 'slug' => 'kuliner', 'type' => 'umkm', 'sort_order' => 0, 'is_active' => '0'];
        config(['partner-registration.category_slugs.umkm' => ['kuliner']]);

        $this->patchJson(route('admin.categories.update', $category), array_replace($fields, ['slug' => 'diganti']))
            ->assertUnprocessable()->assertJsonValidationErrors('slug');
        $this->patchJson(route('admin.categories.update', $category), array_replace($fields, ['type' => 'destination']))
            ->assertUnprocessable()->assertJsonValidationErrors('type');

        $this->get(route('umkm.show', $business->slug))->assertOk();
        $this->patch(route('admin.categories.update', $category), $fields)->assertRedirect();
        $this->assertSame('published', $business->fresh()->status);
        $this->get(route('umkm.show', $business->slug))->assertNotFound();
        $this->assertFalse(app(PartnerRegistration::class)->eligibleCategories()->whereKey($category->id)->exists());
    }

    public function test_admin_schedule_accepts_only_known_days_and_bounded_text(): void
    {
        $this->signIn();
        $category = Category::factory()->destination()->create();
        $fields = array_replace($this->fields($category), [
            'opening_hours' => ['monday' => str_repeat('a', 121), 'holiday' => 'Tutup'],
        ]);

        $this->postJson(route('admin.destinations.store'), $fields)
            ->assertUnprocessable()->assertJsonValidationErrors(['opening_hours', 'opening_hours.monday']);

        $this->assertDatabaseCount('destinations', 0);
    }

    private function signIn(): User
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        return $admin;
    }

    /** @return array<string, mixed> */
    private function fields(Category $category): array
    {
        return [
            'name' => 'Entri QA',
            'slug' => 'entri-qa',
            'category_id' => $category->id,
            'description' => 'Deskripsi fixture',
            'address' => 'Alamat fixture',
            'district' => 'Kecamatan fixture',
            'latitude' => '-6.8500001',
            'longitude' => '107.9000001',
            'opening_hours' => ['monday' => '08:00–17:00'],
            'status' => 'draft',
        ];
    }

    private function png(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('foto.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+pClsAAAAASUVORK5CYII='));
    }
}
