<?php

namespace App;

use App\Http\AdminCatalogImages;
use App\Http\PublicCatalog;
use App\Models\Destination;
use App\Models\Umkm;
use App\Models\UmkmProduct;
use Closure;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use stdClass;
use Throwable;

final class CatalogPhotoImport
{
    public const TABLE = 'catalog_photo_reviews';

    public const ORIGINS = ['team' => 'Dokumentasi kelompok', 'ai' => 'Ilustrasi AI', 'internet' => 'Internet atau pihak ketiga'];

    public const TARGETS = ['destination' => Destination::class, 'umkm' => Umkm::class, 'product' => UmkmProduct::class];

    public function __construct(private AdminCatalogImages $images) {}

    /** @return array<string, mixed> */
    public function run(string $batch, ?string $category, bool $attach, ?string $approval): array
    {
        $package = CatalogImportPackage::open($batch);
        if ($approval === null) {
            return $this->plan($package, $batch, $category, $attach, false);
        }

        return $this->transaction(function (array &$written) use ($package, $batch, $category, $attach, $approval): array {
            $plan = $this->plan($package, $batch, $category, $attach, true);
            $this->assertApproval($plan['approval'], $approval);
            $plan['applied'] = $this->applyPlan($plan, $batch, $package, $written);

            return $plan;
        });
    }

    /** @param array<string, ?string> $batches */
    public function runBulkAttachment(array $batches, ?string $approval): array
    {
        $packages = [];
        foreach ($batches as $batch => $category) {
            $packages[$batch] = CatalogImportPackage::open($batch);
        }

        if ($approval === null) {
            return $this->bulkPlan($batches, $packages, false);
        }

        return $this->transaction(function (array &$written) use ($batches, $packages, $approval): array {
            $plan = $this->bulkPlan($batches, $packages, true);
            $this->assertApproval($plan['approval'], $approval);
            $plan['applied'] = [];
            foreach ($plan['batches'] as $batch => $batchPlan) {
                foreach ($this->applyPlan($batchPlan, $batch, $packages[$batch], $written) as $row) {
                    $plan['applied'][] = ['batch' => $batch] + $row;
                }
            }

            return $plan;
        });
    }

    private function bulkPlan(array $batches, array $packages, bool $lock): array
    {
        $plans = [];
        $summary = [];
        $collections = [];
        foreach ($batches as $batch => $destination) {
            $package = $packages[$batch];
            $plan = $this->plan($package, $batch, $destination, true, $lock, $collections);
            $sourceCategories = [];
            foreach ($package->records as $source) {
                $sourceCategory = $source['category_source'] ?? null;
                $mappedCategory = $sourceCategory === 'wisata' ? ($destination ?? $source['proposed_category_slug'] ?? 'wisata') : $sourceCategory;
                $sourceCategories[$source['source_id']] = is_string($mappedCategory) ? $mappedCategory : 'tanpa-kategori';
            }
            foreach ($plan['rows'] as $row) {
                $source = explode('#', $row['source_ref'] ?? '', 2)[0];
                $category = $sourceCategories[$source] ?? 'tanpa-kategori';
                $status = $row['status'];
                $summary[$category][$status] = ($summary[$category][$status] ?? 0) + 1;
            }
            $plans[$batch] = $plan;
        }
        ksort($summary);

        return [
            'approval' => hash('sha256', serialize(['bulk-attach', array_column($plans, 'approval')])),
            'counts' => $summary, 'batches' => $plans,
        ];
    }

    private function assertApproval(string $expected, string $approval): void
    {
        if (! hash_equals($expected, $approval)) {
            throw new DomainException('Rencana berubah. Jalankan dry run lagi.');
        }
    }

    private function applyPlan(array $plan, string $batch, CatalogImportPackage $package, array &$written): array
    {
        $applied = [];
        foreach ($plan['rows'] as $row) {
            if ($row['status'] === 'register') {
                DB::table(self::TABLE)->insert($this->reviewFields($row) + ['batch' => $batch, 'created_at' => now(), 'updated_at' => now()]);
            } elseif ($row['status'] === 'remap') {
                DB::table(self::TABLE)->where('id', $row['review_id'])->update($this->reviewFields($row) + ['updated_at' => now()]);
            } elseif ($row['status'] === 'attach') {
                $applied[] = $this->attach($row, $package->images[$row['asset_path']], $written);
            }
        }

        return $applied;
    }

    private function transaction(Closure $apply): array
    {
        $written = [];
        $committing = false;
        try {
            return DB::transaction(function () use ($apply, &$written, &$committing): array {
                $result = $apply($written);
                $committing = true;

                return $result;
            });
        } catch (Throwable $error) {
            if (! $committing) {
                foreach ($written as $path) {
                    $this->images->deleteFile($path);
                }
            }

            throw $error;
        }
    }

    /** @return array<string, mixed> */
    private function plan(CatalogImportPackage $package, string $batch, ?string $category, bool $attach, bool $lock, array &$collections = []): array
    {
        $reviews = DB::table(self::TABLE)->where('batch', $batch)->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())->get()->keyBy('asset_path');
        $references = $this->map($package, $category, $lock);
        $rows = [];
        $rights = [];
        foreach ($package->images as $path => $asset) {
            [$ref, $record] = $references[$path] ?? [null, null];
            $review = $reviews->get($path);
            $type = match (true) {
                $record instanceof Destination => 'destination',
                $record instanceof Umkm => 'umkm',
                $record instanceof UmkmProduct => 'product',
                default => null,
            };
            $id = $record?->id;
            $hash = $asset['hash'] ?? null;
            $same = $review && $review->target_type === $type && $review->target_id === $id && $review->source_ref === $ref;
            $rights[$path] = [$review?->rights_evidence, $review?->updated_at, $review?->attached_path];
            $status = match (true) {
                $hash === null => $asset['problem'],
                $review && $review->sha256 !== $hash => 'checksum_changed',
                $review?->attached_path !== null => 'attached',
                $review?->approved_at !== null && ! $same => 'approved_mapping_changed',
                ! $attach && $review === null => 'register',
                ! $attach && ! $same => 'remap',
                ! $attach => 'registered',
                $id === null => 'unmatched',
                ! self::hasApproval($review) => 'awaiting_rights',
                ! self::isDraft($record) => 'target_not_draft',
                default => $this->attachmentStatus($record, $hash, $collections),
            };
            $rows[] = ['asset_path' => $path, 'sha256' => $hash, 'source_ref' => $ref, 'target_type' => $type, 'target_id' => $id,
                'target_name' => $record?->name, 'review_id' => $review?->id, 'origin' => $review?->origin,
                'approved_at' => $review?->approved_at, 'approved_by' => $review?->approved_by, 'status' => $status];
        }
        $approval = hash('sha256', serialize([$package->checksum, $batch, $category, $attach, DB::getDriverName(), DB::getDatabaseName(), DB::getConfig('host'), DB::getConfig('port'), $rows, $rights, $collections]));

        return ['manifest' => $package->checksum, 'approval' => $approval, 'rows' => $rows];
    }

    public static function hasApproval(?stdClass $review): bool
    {
        return $review?->approved_at !== null && $review->approved_by !== null
            && isset(self::ORIGINS[$review->origin]) && filled($review->rights_evidence);
    }

    /** @return array<string, array{?string, Destination|Umkm|UmkmProduct|null}> */
    private function map(CatalogImportPackage $package, ?string $destinationCategory, bool $lock): array
    {
        $references = [];
        $ids = [];
        foreach ($package->records as $row) {
            $ref = $row['source_id'] ?? null;
            if (! is_array($row) || ! is_string($ref) || ! preg_match('/\A[a-z0-9][a-z0-9_-]{0,63}\z/', $ref) || isset($ids[$ref])
                || ! CatalogImportPackage::isList($row['images'] ?? [], 36) || ! CatalogImportPackage::isList($row['menu_items'] ?? [], 80)) {
                throw new DomainException('Identitas sumber atau daftar foto tidak valid.');
            }
            $ids[$ref] = true;
            $target = $this->parent($row, $destinationCategory, $lock);
            foreach ($row['images'] ?? [] as $path) {
                $this->reference($references, $path, $ref, $target);
            }
            $products = $target instanceof Umkm ? $target->products()->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())->get() : collect();
            $menu = collect($row['menu_items'] ?? [])->groupBy(fn (mixed $item): string => is_string($item['name'] ?? null) ? $this->normalize($item['name']) : '');
            foreach ($row['menu_items'] ?? [] as $index => $item) {
                if (! is_array($item) || ! isset($item['image'])) {
                    continue;
                }
                $name = is_string($item['name'] ?? null) ? $this->normalize($item['name']) : '';
                $matches = $products->filter(fn (UmkmProduct $product): bool => $this->normalize($product->name) === $name);
                $product = $name !== '' && $menu->get($name)->count() === 1 && $matches->count() === 1 && $matches->first()->status !== 'archived'
                    ? $matches->first() : null;
                $product?->setRelation('umkm', $target);
                $this->reference($references, $item['image'], $ref.'#'.($index + 1), $product);
            }
        }

        return $references;
    }

    /** @param array<string, mixed> $row */
    private function parent(array $row, ?string $destinationCategory, bool $lock): Destination|Umkm|null
    {
        $sourceCategory = $row['category_source'] ?? null;
        $name = $row['name'] ?? null;
        if (! is_string($sourceCategory) || ! is_string($name) || ! is_string($row['address'] ?? null) || blank($row['address'])) {
            return null;
        }
        $destination = $sourceCategory === 'wisata';
        $category = $destination ? ($destinationCategory ?? ($row['proposed_category_slug'] ?? null)) : $sourceCategory;
        $slug = Str::slug($name);
        if (! is_string($category) || str_starts_with($category, 'demo-') || $slug === '' || str_starts_with($slug, 'demo-')
            || (! $destination && ! isset(PublicCatalog::BUSINESSES[$category]))) {
            return null;
        }

        $model = $destination ? Destination::class : Umkm::class;
        $record = $model::query()->where('slug', $slug)->where('status', '!=', 'archived')
            ->whereHas('category', fn ($query) => $query->where(['slug' => $category, 'type' => $destination ? 'destination' : 'umkm', 'is_active' => true]))
            ->when($lock, fn ($query) => $query->lockForUpdate())->first();

        return $record && $record->slug === $slug && $this->normalize($name) === $this->normalize($record->name)
            && $this->normalize($row['address']) === $this->normalize($record->address) ? $record : null;
    }

    private function normalize(string $text): string
    {
        return Str::lower(Str::squish($text));
    }

    public static function isDraft(Destination|Umkm|UmkmProduct|null $record): bool
    {
        $parent = $record instanceof UmkmProduct ? $record->umkm : $record;

        return $record?->status === 'draft' && $parent?->status === 'draft' && $parent->published_at === null;
    }

    /** @param array<string, array{?string, Destination|Umkm|UmkmProduct|null}> $references */
    private function reference(array &$references, mixed $path, string $ref, Destination|Umkm|UmkmProduct|null $record): void
    {
        if (CatalogImportPackage::isImagePath($path)) {
            $references[$path] = isset($references[$path]) ? [null, null] : [$ref, $record];
        }
    }

    /** @param array<string, array{count: int, next: int, hashes: list<string>}> $collections */
    private function attachmentStatus(Destination|Umkm|UmkmProduct $record, string $hash, array &$collections): string
    {
        $key = $record->getTable().':'.$record->id;
        if ($record instanceof UmkmProduct) {
            if ($record->photo_path !== null || isset($collections[$key])) {
                return 'product_photo_exists';
            }
            $collections[$key] = ['count' => 1, 'next' => 0, 'hashes' => [$hash]];

            return 'attach';
        }

        if (! isset($collections[$key])) {
            $gallery = $record->images()->orderBy('id')->get();
            $hashes = [];
            foreach ($gallery as $image) {
                if ($image->isManagedUpload() || ($image->disk === 'public' && $image->public_url !== null)) {
                    $stream = Storage::disk($image->disk)->readStream($image->path);
                    if (is_resource($stream)) {
                        try {
                            $context = hash_init('sha256');
                            if (hash_update_stream($context, $stream, 4 * 1024 * 1024 + 1) <= 4 * 1024 * 1024) {
                                $hashes[] = hash_final($context);
                            }
                        } finally {
                            fclose($stream);
                        }
                    }
                }
            }
            $collections[$key] = ['count' => $gallery->count(), 'next' => ($gallery->max('sort_order') ?? -1) + 1, 'hashes' => $hashes];
        }
        $gallery = &$collections[$key];
        if (in_array($hash, $gallery['hashes'], true)) {
            return 'duplicate_image';
        }
        if ($gallery['count'] >= 12 || $gallery['next'] > 65535) {
            return 'gallery_full';
        }
        $gallery['hashes'][] = $hash;
        $gallery['count']++;
        $gallery['next']++;

        return 'attach';
    }

    /** @param array<string, mixed> $row */
    private function reviewFields(array $row): array
    {
        return array_intersect_key($row, array_flip(['asset_path', 'sha256', 'source_ref', 'target_type', 'target_id']));
    }

    /** @param array<string, mixed> $row
     * @param  array{path: string, hash: string, approved: bool}  $asset
     * @param  list<string>  $written
     */
    private function attach(array $row, array $asset, array &$written): array
    {
        CatalogImportPackage::assertUnchangedImage($asset);
        $disk = Storage::disk('local');
        $root = realpath(storage_path('app/private'));
        $uploads = $disk->path('catalog-uploads');
        if ($root === false || realpath($disk->path('')) !== $root || is_link($uploads)
            || (is_dir($uploads) && realpath($uploads) !== $root.DIRECTORY_SEPARATOR.'catalog-uploads')) {
            throw new RuntimeException('Disk unggahan privat tidak aman.');
        }
        CatalogImportPackage::assertPrivatePath($root.DIRECTORY_SEPARATOR.'catalog-uploads');
        $path = $this->images->store(new UploadedFile($asset['path'], basename($asset['path']), test: true));
        $written[] = $path;
        if (@hash_file('sha256', $disk->path($path)) !== $asset['hash']) {
            throw new RuntimeException('Checksum salinan berbeda.');
        }
        $caption = $row['origin'] === 'ai' ? self::ORIGINS['ai'] : null;
        $id = $row['target_id'];
        if ($row['target_type'] === 'product') {
            $product = UmkmProduct::query()->findOrFail($id);
            $product->photo_path = $path;
            $product->photo_caption = $caption;
            if (! $product->save()) {
                throw new RuntimeException('Foto produk gagal disimpan.');
            }
        } else {
            $model = $row['target_type'] === 'destination' ? Destination::class : Umkm::class;
            $this->images->attach($model::query()->findOrFail($id), $path, null, $caption);
        }
        DB::table(self::TABLE)->where('id', $row['review_id'])->update(['attached_path' => $path, 'updated_at' => now()]);

        return ['review_id' => $row['review_id'], 'target_type' => $row['target_type'], 'target_id' => $id, 'private_path' => $path];
    }
}
