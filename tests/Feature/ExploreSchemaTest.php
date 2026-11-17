<?php

namespace Tests\Feature;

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
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class ExploreSchemaTest extends TestCase
{
    use UsesIsolatedDatabase;

    public function test_models_persist_their_relationships_and_cast_content_attributes(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create(['type' => 'destination', 'is_active' => true, 'sort_order' => 3]);
        $destination = Destination::factory()->for($category)->for($user, 'creator')->create([
            'latitude' => '-6.8580000',
            'longitude' => '107.9210000',
            'ticket_price' => '15000.50',
            'opening_hours' => ['monday' => ['08:00', '17:00']],
            'published_at' => '2026-11-17 08:00:00',
        ]);
        $destinationImage = DestinationImage::factory()->for($destination)->create(['sort_order' => 2]);
        $businessCategory = Category::factory()->create(['type' => 'umkm']);
        $umkm = Umkm::factory()->for($businessCategory, 'category')->for($user, 'owner')->create([
            'latitude' => '-6.8600000',
            'longitude' => '107.9200000',
            'opening_hours' => ['sunday' => ['09:00', '15:00']],
        ]);
        $umkmImage = UmkmImage::factory()->for($umkm)->create();

        $destination = $destination->fresh();
        $umkm = $umkm->fresh();

        $this->assertTrue($destination->category->is($category));
        $this->assertTrue($destination->creator->is($user));
        $this->assertTrue($category->destinations->sole()->is($destination));
        $this->assertTrue($user->createdDestinations->sole()->is($destination));
        $this->assertTrue($destination->images->sole()->is($destinationImage));
        $this->assertTrue($destinationImage->destination->is($destination));
        $this->assertSame('-6.8580000', $destination->latitude);
        $this->assertSame('107.9210000', $destination->longitude);
        $this->assertSame('15000.50', $destination->ticket_price);
        $this->assertSame(['monday' => ['08:00', '17:00']], $destination->opening_hours);
        $this->assertSame('2026-11-17 08:00:00', $destination->published_at->format('Y-m-d H:i:s'));
        $this->assertTrue($category->fresh()->is_active);
        $this->assertSame(3, $category->fresh()->sort_order);
        $this->assertSame(2, $destinationImage->fresh()->sort_order);

        $this->assertTrue($umkm->category->is($businessCategory));
        $this->assertTrue($umkm->owner->is($user));
        $this->assertTrue($businessCategory->umkms->sole()->is($umkm));
        $this->assertTrue($user->umkms->sole()->is($umkm));
        $this->assertTrue($umkm->images->sole()->is($umkmImage));
        $this->assertTrue($umkmImage->umkm->is($umkm));
        $this->assertSame('-6.8600000', $umkm->latitude);
        $this->assertSame('107.9200000', $umkm->longitude);
        $this->assertSame(['sunday' => ['09:00', '15:00']], $umkm->opening_hours);
    }

    public function test_new_accounts_default_to_user_and_public_mass_assignment_cannot_promote_them(): void
    {
        $user = User::factory()->create()->fresh();

        $user->fill(['name' => 'Updated profile', 'role' => 'admin'])->save();

        $this->assertSame('user', $user->fresh()->role);
        $this->assertSame('Updated profile', $user->fresh()->name);
    }

    #[DataProvider('validRoles')]
    public function test_trusted_role_assignment_accepts_each_supported_role(string $role): void
    {
        $user = User::factory()->create();

        $user->forceFill(['role' => $role])->save();

        $this->assertSame($role, $user->fresh()->role);
    }

    public static function validRoles(): array
    {
        return ['admin' => ['admin'], 'mitra' => ['mitra'], 'user' => ['user']];
    }

    #[DataProvider('invalidEnums')]
    public function test_database_rejects_unknown_role_category_type_and_content_status(string $modelClass, string $column): void
    {
        $record = $modelClass::factory()->create();
        $originalValue = $record->fresh()->getRawOriginal($column);

        $this->assertConstraintRejected(fn () => DB::table($record->getTable())->where('id', $record->id)->update([$column => 'unsupported']));

        $this->assertSame($originalValue, $record->fresh()->getRawOriginal($column));
    }

    public static function invalidEnums(): array
    {
        return [
            'account role' => [User::class, 'role'],
            'category type' => [Category::class, 'type'],
            'destination status' => [Destination::class, 'status'],
            'umkm status' => [Umkm::class, 'status'],
        ];
    }

    #[DataProvider('slugModels')]
    public function test_database_rejects_duplicate_slugs(string $modelClass): void
    {
        $record = $modelClass::factory()->create(['slug' => 'same-slug']);

        $this->assertConstraintRejected(fn () => $modelClass::factory()->create(['slug' => 'same-slug']));

        $this->assertSame(1, $modelClass::where('slug', 'same-slug')->count());
        $this->assertModelExists($record);
    }

    public static function slugModels(): array
    {
        return ['category' => [Category::class], 'destination' => [Destination::class], 'umkm' => [Umkm::class]];
    }

    #[DataProvider('parentForeignKeys')]
    public function test_database_rejects_content_or_images_with_missing_parents(string $modelClass, string $column): void
    {
        $this->assertConstraintRejected(fn () => $modelClass::factory()->create([$column => 999999]));

        $this->assertSame(0, $modelClass::count());
    }

    public static function parentForeignKeys(): array
    {
        return [
            'destination category' => [Destination::class, 'category_id'],
            'umkm category' => [Umkm::class, 'category_id'],
            'destination image' => [DestinationImage::class, 'destination_id'],
            'umkm image' => [UmkmImage::class, 'umkm_id'],
        ];
    }

    #[DataProvider('contentModels')]
    public function test_category_cannot_be_deleted_while_even_soft_deleted_content_references_it(string $modelClass): void
    {
        $record = $modelClass::factory()->create();
        $category = $record->category;
        $record->delete();

        $this->assertConstraintRejected(fn () => $category->delete());

        $this->assertModelExists($category);
        $this->assertSoftDeleted($record);
    }

    public static function contentModels(): array
    {
        return ['destination' => [Destination::class], 'umkm' => [Umkm::class]];
    }

    public function test_deleting_a_user_preserves_content_and_clears_creator_and_owner(): void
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

    public function test_admin_managed_umkm_and_destination_can_exist_without_owner_or_creator(): void
    {
        $destination = Destination::factory()->create(['created_by' => null]);
        $umkm = Umkm::factory()->create(['owner_id' => null]);

        $this->assertNull($destination->fresh()->creator);
        $this->assertNull($umkm->fresh()->owner);
        $this->assertModelExists($destination);
        $this->assertModelExists($umkm);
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
    public function test_force_delete_cascades_to_image_rows(string $modelClass, string $imageClass, string $relation): void
    {
        $record = $modelClass::factory()->create();
        $image = $imageClass::factory()->for($record, $relation)->create();
        $record->delete();

        $record->forceDelete();

        $this->assertNull($modelClass::withTrashed()->find($record->id));
        $this->assertModelMissing($image);
    }

    #[DataProvider('imageCollisions')]
    public function test_image_order_and_storage_path_are_unique_per_parent(string $modelClass, string $imageClass, string $relation, array $collision): void
    {
        $record = $modelClass::factory()->create();
        $image = $imageClass::factory()->for($record, $relation)->create(['disk' => 'public', 'path' => 'images/first.jpg', 'sort_order' => 0]);

        $this->assertConstraintRejected(fn () => $imageClass::factory()->for($record, $relation)->create($collision));

        $this->assertSame(1, $record->images()->count());
        $this->assertModelExists($image);
    }

    public static function contentAndImages(): array
    {
        return [
            'destination' => [Destination::class, DestinationImage::class, 'destination'],
            'umkm' => [Umkm::class, UmkmImage::class, 'umkm'],
        ];
    }

    public static function imageCollisions(): array
    {
        return [
            'destination order' => [Destination::class, DestinationImage::class, 'destination', ['disk' => 'public', 'path' => 'images/second.jpg', 'sort_order' => 0]],
            'destination path' => [Destination::class, DestinationImage::class, 'destination', ['disk' => 'public', 'path' => 'images/first.jpg', 'sort_order' => 1]],
            'umkm order' => [Umkm::class, UmkmImage::class, 'umkm', ['disk' => 'public', 'path' => 'images/second.jpg', 'sort_order' => 0]],
            'umkm path' => [Umkm::class, UmkmImage::class, 'umkm', ['disk' => 'public', 'path' => 'images/first.jpg', 'sort_order' => 1]],
        ];
    }

    #[DataProvider('guardedContent')]
    public function test_public_mass_assignment_cannot_change_content_ownership_or_publication(string $modelClass, string $ownerColumn): void
    {
        $record = $modelClass::factory()->create([$ownerColumn => null, 'status' => 'draft', 'published_at' => null]);
        $user = User::factory()->create();

        $record->fill(['name' => 'Edited content', $ownerColumn => $user->id, 'status' => 'published', 'published_at' => '2026-11-17 10:00:00'])->save();

        $record = $record->fresh();
        $this->assertNull($record->{$ownerColumn});
        $this->assertSame('draft', $record->status);
        $this->assertNull($record->published_at);
        $this->assertSame('Edited content', $record->name);
    }

    public static function guardedContent(): array
    {
        return ['destination' => [Destination::class, 'created_by'], 'umkm' => [Umkm::class, 'owner_id']];
    }

    private function assertConstraintRejected(Closure $operation): void
    {
        try {
            $operation();
            $this->fail('The database accepted an operation that should violate an application constraint.');
        } catch (QueryException $exception) {
            $this->assertSame('23000', $exception->errorInfo[0]);
        }
    }
}
