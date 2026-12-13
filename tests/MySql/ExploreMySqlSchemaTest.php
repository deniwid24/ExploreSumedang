<?php

namespace Tests\MySql;

use App\Models\Category;
use App\Models\Destination;
use App\Models\DestinationImage;
use App\Models\Umkm;
use App\Models\UmkmImage;
use App\Models\User;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\UsesMySqlSchema;
use Tests\MySqlTestCase;

class ExploreMySqlSchemaTest extends MySqlTestCase
{
    use UsesMySqlSchema;

    public function test_public_category_search_counts_only_published_records_on_the_guarded_mysql_connection(): void
    {
        $this->freezeTime();

        $category = Category::factory()->umkm()->create(['name' => 'Kerajinan', 'slug' => 'kerajinan']);
        $business = Umkm::factory()->for($category)->create([
            'name' => 'Anyaman 100% Bambu',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);
        Umkm::factory()->for($category)->create([
            'name' => 'Anyaman 100 Bambu',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);
        Umkm::factory()->for($category)->create(['name' => 'Anyaman 100% Draf']);

        $craftUrl = route('umkm.index', ['category' => $category->slug]);
        $response = $this->get(route('kategori.index', ['q' => '100%']))
            ->assertOk()->assertViewIs('kategori.index');
        $craftCategory = array_column($response->viewData('catalogCategories'), null, 'key')['kerajinan'];
        $recommendation = $response->viewData('cards')->sole();

        $this->assertSame(2, $craftCategory['publishedCount']);
        $this->assertSame($craftUrl, $craftCategory['href']);
        $this->assertSame('kerajinan', $recommendation['categoryKey']);
        $this->assertSame('umkm', $recommendation['objectType']);
        $this->assertSame($business->id, $recommendation['objectId']);
        $this->assertSame(route('umkm.show', $business->slug), $recommendation['detailUrl']);

        $craft = $this->get(route('umkm.index', ['category' => $category->slug, 'q' => '100%']))
            ->assertOk()->assertViewIs('catalog.index');
        $this->assertSame('kerajinan', $craft->viewData('catalogKey'));
        $this->assertSame([$business->id], $craft->viewData('businesses')->modelKeys());
    }

    public function test_public_umkm_search_and_detail_use_the_guarded_mysql_connection(): void
    {
        $category = Category::factory()->umkm()->create();
        $business = Umkm::factory()->for($category)->create([
            'name' => 'Kriya 100% Demonstrasi',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);
        Umkm::factory()->for($category)->create([
            'name' => 'Kriya 100 persen',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);
        $draft = Umkm::factory()->for($category)->create(['name' => 'Kriya 100% Draf']);

        $response = $this->get(route('umkm.index', ['q' => '100%', 'category' => $category->slug]))->assertOk();

        $this->assertSame([$business->id], $response->viewData('businesses')->modelKeys());
        $this->get(route('umkm.show', $business->slug))->assertOk()->assertSee($business->name);
        $this->get(route('umkm.show', $draft->slug))->assertNotFound();
    }

    public function test_accounts_default_to_user_and_public_assignment_cannot_promote_them(): void
    {
        $user = User::factory()->create()->fresh();

        $user->fill(['name' => 'Updated profile', 'role' => 'admin'])->save();

        $this->assertSame('user', $user->fresh()->role);
        $this->assertSame('Updated profile', $user->fresh()->name);
    }

    #[DataProvider('supportedRoles')]
    public function test_trusted_assignment_accepts_supported_roles(string $role): void
    {
        $user = User::factory()->create();

        $user->forceFill(['role' => $role])->save();

        $this->assertSame($role, $user->fresh()->role);
    }

    public static function supportedRoles(): array
    {
        return ['admin' => ['admin'], 'mitra' => ['mitra'], 'user' => ['user']];
    }

    #[DataProvider('enumColumns')]
    public function test_mysql_rejects_unsupported_enum_values(string $modelClass, string $column): void
    {
        $record = $modelClass::factory()->create();
        $original = $record->fresh()->getRawOriginal($column);

        $this->assertMySqlConstraintRejected(
            fn () => DB::table($record->getTable())->where('id', $record->id)->update([$column => 'unsupported']),
            1265,
        );

        $this->assertSame($original, $record->fresh()->getRawOriginal($column));
    }

    public static function enumColumns(): array
    {
        return [
            'user role' => [User::class, 'role'],
            'category type' => [Category::class, 'type'],
            'destination status' => [Destination::class, 'status'],
            'umkm status' => [Umkm::class, 'status'],
        ];
    }

    #[DataProvider('slugModels')]
    public function test_mysql_rejects_duplicate_slugs(string $modelClass): void
    {
        $record = $modelClass::factory()->create();

        $this->assertMySqlConstraintRejected(fn () => $modelClass::factory()->create(['slug' => $record->slug]), 1062);

        $this->assertSame(1, $modelClass::where('slug', $record->slug)->count());
        $this->assertModelExists($record);
    }

    public static function slugModels(): array
    {
        return ['category' => [Category::class], 'destination' => [Destination::class], 'umkm' => [Umkm::class]];
    }

    #[DataProvider('foreignKeys')]
    public function test_mysql_rejects_missing_foreign_key_parents(string $modelClass, string $column): void
    {
        $record = $modelClass::factory()->create();
        $original = $record->fresh()->getRawOriginal($column);

        $this->assertMySqlConstraintRejected(
            fn () => DB::table($record->getTable())->where('id', $record->id)->update([$column => PHP_INT_MAX]),
            1452,
        );

        $this->assertSame($original, $record->fresh()->getRawOriginal($column));
    }

    public static function foreignKeys(): array
    {
        return [
            'destination category' => [Destination::class, 'category_id'],
            'destination creator' => [Destination::class, 'created_by'],
            'umkm category' => [Umkm::class, 'category_id'],
            'umkm owner' => [Umkm::class, 'owner_id'],
            'destination image' => [DestinationImage::class, 'destination_id'],
            'umkm image' => [UmkmImage::class, 'umkm_id'],
        ];
    }

    #[DataProvider('contentModels')]
    public function test_mysql_restricts_category_deletion_even_for_soft_deleted_content(string $modelClass): void
    {
        $record = $modelClass::factory()->create();
        $category = $record->category;
        $record->delete();

        $this->assertMySqlConstraintRejected(fn () => $category->delete(), 1451);

        $this->assertModelExists($category);
        $this->assertSoftDeleted($record);
    }

    public static function contentModels(): array
    {
        return ['destination' => [Destination::class], 'umkm' => [Umkm::class]];
    }

    public function test_mysql_preserves_content_and_nulls_ownership_when_a_user_is_deleted(): void
    {
        $user = User::factory()->create();
        $destination = Destination::factory()->for($user, 'creator')->create();
        $umkm = Umkm::factory()->for($user, 'owner')->create();

        $user->delete();

        $this->assertModelMissing($user);
        $this->assertModelExists($destination);
        $this->assertModelExists($umkm);
        $this->assertNull($destination->fresh()->created_by);
        $this->assertNull($umkm->fresh()->owner_id);
    }

    #[DataProvider('contentAndImages')]
    public function test_image_order_is_unique_within_each_parent(string $modelClass, string $imageClass, string $relation): void
    {
        $record = $modelClass::factory()->create();
        $image = $imageClass::factory()->for($record, $relation)->create(['sort_order' => 4]);

        $this->assertMySqlConstraintRejected(fn () => $imageClass::factory()->for($record, $relation)->create(['sort_order' => 4]), 1062);

        $this->assertSame(1, $record->images()->count());
        $this->assertModelExists($image);
    }

    #[DataProvider('contentAndImages')]
    public function test_image_storage_path_is_unique_within_each_parent(string $modelClass, string $imageClass, string $relation): void
    {
        $record = $modelClass::factory()->create();
        $image = $imageClass::factory()->for($record, $relation)->create(['sort_order' => 0]);

        $this->assertMySqlConstraintRejected(
            fn () => $imageClass::factory()->for($record, $relation)->create(['disk' => $image->disk, 'path' => $image->path, 'sort_order' => 1]),
            1062,
        );

        $this->assertSame(1, $record->images()->count());
        $this->assertModelExists($image);
    }

    #[DataProvider('contentAndImages')]
    public function test_different_parents_can_reuse_image_paths_and_order(string $modelClass, string $imageClass, string $relation): void
    {
        $first = $modelClass::factory()->create();
        $second = $modelClass::factory()->create();
        $image = $imageClass::factory()->for($first, $relation)->create(['sort_order' => 0]);

        $otherImage = $imageClass::factory()->for($second, $relation)->create(['disk' => $image->disk, 'path' => $image->path, 'sort_order' => 0]);

        $this->assertTrue($first->images->sole()->is($image));
        $this->assertTrue($second->images->sole()->is($otherImage));
    }

    #[DataProvider('invalidCoordinates')]
    public function test_mysql_rejects_invalid_or_partial_coordinates(string $modelClass, array $coordinates): void
    {
        $record = $modelClass::factory()->create(['latitude' => null, 'longitude' => null]);

        $this->assertMySqlConstraintRejected(fn () => DB::table($record->getTable())->where('id', $record->id)->update($coordinates), $this->checkConstraintErrorCode());

        $this->assertNull($record->fresh()->latitude);
        $this->assertNull($record->fresh()->longitude);
    }

    public static function invalidCoordinates(): array
    {
        $cases = [];
        $coordinates = [
            'latitude below minimum' => ['latitude' => '-90.0000001', 'longitude' => '0'],
            'latitude above maximum' => ['latitude' => '90.0000001', 'longitude' => '0'],
            'longitude below minimum' => ['latitude' => '0', 'longitude' => '-180.0000001'],
            'longitude above maximum' => ['latitude' => '0', 'longitude' => '180.0000001'],
            'latitude only' => ['latitude' => '-6.8', 'longitude' => null],
            'longitude only' => ['latitude' => null, 'longitude' => '107.9'],
        ];

        foreach (['destination' => Destination::class, 'umkm' => Umkm::class] as $type => $modelClass) {
            foreach ($coordinates as $case => $values) {
                $cases[$type.' '.$case] = [$modelClass, $values];
            }
        }

        return $cases;
    }

    #[DataProvider('validCoordinates')]
    public function test_mysql_accepts_null_coordinates_and_geographic_boundaries(string $modelClass, ?string $latitude, ?string $longitude): void
    {
        $record = $modelClass::factory()->create(['latitude' => $latitude, 'longitude' => $longitude]);

        $this->assertSame($latitude, $record->fresh()->latitude);
        $this->assertSame($longitude, $record->fresh()->longitude);
    }

    public static function validCoordinates(): array
    {
        $cases = [];

        foreach (['destination' => Destination::class, 'umkm' => Umkm::class] as $type => $modelClass) {
            $cases[$type.' unknown'] = [$modelClass, null, null];
            $cases[$type.' lower boundaries'] = [$modelClass, '-90.0000000', '-180.0000000'];
            $cases[$type.' upper boundaries'] = [$modelClass, '90.0000000', '180.0000000'];
        }

        return $cases;
    }

    public function test_mysql_rejects_negative_ticket_prices(): void
    {
        $destination = Destination::factory()->create(['ticket_price' => '1000.00']);

        $this->assertMySqlConstraintRejected(fn () => DB::table('destinations')->where('id', $destination->id)->update(['ticket_price' => '-0.01']), $this->checkConstraintErrorCode());

        $this->assertSame('1000.00', $destination->fresh()->ticket_price);
    }

    #[DataProvider('validTicketPrices')]
    public function test_mysql_accepts_unknown_or_free_ticket_prices(?string $price): void
    {
        $destination = Destination::factory()->create(['ticket_price' => $price]);

        $this->assertSame($price, $destination->fresh()->ticket_price);
    }

    public static function validTicketPrices(): array
    {
        return ['unknown' => [null], 'free' => ['0.00']];
    }

    #[DataProvider('contentModels')]
    public function test_mysql_rejects_publication_without_a_publication_date(string $modelClass): void
    {
        $record = $modelClass::factory()->create(['status' => 'draft', 'published_at' => null]);

        $this->assertMySqlConstraintRejected(fn () => DB::table($record->getTable())->where('id', $record->id)->update(['status' => 'published']), $this->checkConstraintErrorCode());

        $this->assertSame('draft', $record->fresh()->status);
        $this->assertNull($record->fresh()->published_at);
    }

    #[DataProvider('contentModels')]
    public function test_mysql_accepts_consistent_publication(string $modelClass): void
    {
        $record = $modelClass::factory()->create(['status' => 'published', 'published_at' => '2026-11-17 08:00:00']);

        $this->assertSame('published', $record->fresh()->status);
        $this->assertSame('2026-11-17 08:00:00', $record->fresh()->published_at->format('Y-m-d H:i:s'));
    }

    public function test_eloquent_relations_and_casts_round_trip_on_mysql(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->destination()->create(['is_active' => true, 'sort_order' => 3]);
        $businessCategory = Category::factory()->umkm()->create();
        $destination = Destination::factory()->for($category)->for($user, 'creator')->create([
            'latitude' => '-6.8580000', 'longitude' => '107.9210000', 'ticket_price' => '15000.50',
            'opening_hours' => ['monday' => ['08:00', '17:00']],
        ]);
        $image = DestinationImage::factory()->for($destination)->create(['sort_order' => 2]);
        $umkm = Umkm::factory()->for($businessCategory, 'category')->for($user, 'owner')->create([
            'latitude' => '-6.8600000', 'longitude' => '107.9200000',
            'opening_hours' => ['sunday' => ['09:00', '15:00']],
        ]);
        $businessImage = UmkmImage::factory()->for($umkm)->create();

        $destination = $destination->fresh();
        $umkm = $umkm->fresh();

        $this->assertTrue($destination->category->is($category));
        $this->assertTrue($destination->creator->is($user));
        $this->assertTrue($category->destinations->sole()->is($destination));
        $this->assertTrue($user->createdDestinations->sole()->is($destination));
        $this->assertTrue($destination->images->sole()->is($image));
        $this->assertTrue($image->destination->is($destination));
        $this->assertSame('-6.8580000', $destination->latitude);
        $this->assertSame('107.9210000', $destination->longitude);
        $this->assertSame('15000.50', $destination->ticket_price);
        $this->assertSame(['monday' => ['08:00', '17:00']], $destination->opening_hours);
        $this->assertTrue($category->fresh()->is_active);
        $this->assertSame(3, $category->fresh()->sort_order);
        $this->assertSame(2, $image->fresh()->sort_order);

        $this->assertTrue($umkm->category->is($businessCategory));
        $this->assertTrue($umkm->owner->is($user));
        $this->assertTrue($businessCategory->umkms->sole()->is($umkm));
        $this->assertTrue($user->umkms->sole()->is($umkm));
        $this->assertTrue($umkm->images->sole()->is($businessImage));
        $this->assertTrue($businessImage->umkm->is($umkm));
        $this->assertSame('-6.8600000', $umkm->latitude);
        $this->assertSame('107.9200000', $umkm->longitude);
        $this->assertSame(['sunday' => ['09:00', '15:00']], $umkm->opening_hours);
    }

    #[DataProvider('contentAndImages')]
    public function test_soft_delete_preserves_images_and_restore_recovers_content(string $modelClass, string $imageClass, string $relation): void
    {
        $record = $modelClass::factory()->create();
        $image = $imageClass::factory()->for($record, $relation)->create();

        $record->delete();

        $this->assertSoftDeleted($record);
        $this->assertNull($modelClass::find($record->id));
        $this->assertModelExists($image);

        $record->restore();

        $this->assertModelExists($record);
        $this->assertTrue($record->fresh()->images->sole()->is($image));
    }

    #[DataProvider('contentAndImages')]
    public function test_permanent_deletion_cascades_to_images(string $modelClass, string $imageClass, string $relation): void
    {
        $record = $modelClass::factory()->create();
        $image = $imageClass::factory()->for($record, $relation)->create();
        $record->delete();

        $record->forceDelete();

        $this->assertNull($modelClass::withTrashed()->find($record->id));
        $this->assertModelMissing($image);
    }

    public static function contentAndImages(): array
    {
        return [
            'destination' => [Destination::class, DestinationImage::class, 'destination'],
            'umkm' => [Umkm::class, UmkmImage::class, 'umkm'],
        ];
    }

    private function assertMySqlConstraintRejected(Closure $operation, int $expectedNativeCode): void
    {
        try {
            $operation();
            $this->fail('MySQL accepted an operation that should violate an application constraint.');
        } catch (QueryException $exception) {
            $this->assertSame($expectedNativeCode, (int) ($exception->errorInfo[1] ?? 0));
        }
    }
}
