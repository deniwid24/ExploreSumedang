<?php

namespace App;

use App\Http\AdminCatalogImages;
use App\Http\PublicCatalog;
use App\Models\Category;
use App\Models\Destination;
use App\Models\Umkm;
use App\Models\UmkmProduct;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;

final class CatalogPublication
{
    public function __construct(private CatalogPublicationFiles $files) {}

    /** @param array<string, ?string> $batches */
    public function run(array $batches, ?string $verificationFile, ?string $journal, ?string $approval): array
    {
        $verification = $this->files->verification($verificationFile);
        $packages = [];
        foreach ($batches as $batch => $category) {
            $packages[$batch] = CatalogImportPackage::open($batch);
        }
        if ($approval === null) {
            return $this->plan($batches, $packages, $verification, false)['report'];
        }

        return DB::transaction(function () use ($batches, $packages, $verification, $journal, $approval): array {
            $plan = $this->plan($batches, $packages, $verification, true);
            $report = $plan['report'];
            $this->assertApproval($report['approval'], $approval);
            $entries = [];
            foreach ($plan['changes'] as $ref => $change) {
                $entry = $this->publish($change['type'], $change['record'], $change['available']);
                $entries[] = ['source' => $ref] + $entry;
            }
            if ($entries !== []) {
                $this->files->createJournal($journal ?? throw new DomainException('Apply memerlukan nama jurnal privat.'), $entries);
            }
            $report['applied'] = array_column($entries, 'source');
            $report['journal'] = $entries === [] ? null : $journal;

            return $report;
        });
    }

    public function rollback(string $journal, ?string $approval): array
    {
        $entries = $this->files->journal($journal);
        if ($approval === null) {
            return $this->rollbackPlan($entries, $journal, false)['report'];
        }

        return DB::transaction(function () use ($entries, $journal, $approval): array {
            $plan = $this->rollbackPlan($entries, $journal, true);
            $report = $plan['report'];
            $this->assertApproval($report['approval'], $approval);
            if (isset($report['counts']['conflict'])) {
                throw new DomainException('Rollback ditahan karena data berubah setelah publikasi.');
            }
            foreach (array_reverse($plan['changes'], preserve_keys: true) as $ref => [$record, $before]) {
                $record->forceFill($before);
                $record->timestamps = false;
                if (! $record->save()) {
                    throw new RuntimeException('Rollback katalog gagal.');
                }
                $report['applied'][] = $ref;
            }

            return $report;
        });
    }

    private function plan(array $batches, array $packages, array $verification, bool $lock): array
    {
        $attachmentReviews = DB::table(CatalogPhotoImport::TABLE)->whereIn('batch', array_keys($batches))
            ->whereNotNull('attached_path')->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())
            ->get()->groupBy(fn (object $review): string => $review->target_type.':'.$review->target_id.':'.$review->attached_path);
        $rows = [];
        $snapshots = [];
        $changes = [];
        $manifests = [];
        $targets = [];
        foreach ($batches as $batch => $destinationCategory) {
            $package = $packages[$batch];
            $manifests[$batch] = $package->checksum;
            foreach ($package->records as $source) {
                $ref = $source['source_id'] ?? null;
                if (! is_string($ref) || ! preg_match('/\A[a-z0-9][a-z0-9_-]{0,63}\z/', $ref)
                    || isset($rows[$ref]) || ! CatalogImportPackage::isList($source['menu_items'] ?? [], 80)) {
                    throw new DomainException('Referensi sumber ganda atau struktur paket publikasi tidak valid.');
                }
                $sourceCategory = $source['category_source'] ?? null;
                $type = $sourceCategory === 'wisata' ? 'destination' : 'umkm';
                $category = $type === 'destination' ? ($destinationCategory ?? $source['proposed_category_slug'] ?? null) : $sourceCategory;
                $record = $this->parent($source, $type, $lock);
                if ($record !== null) {
                    $target = $type.':'.$record->id;
                    if (isset($targets[$target])) {
                        throw new DomainException('Lebih dari satu referensi paket menunjuk target katalog yang sama.');
                    }
                    $targets[$target] = true;
                }
                $products = $record instanceof Umkm
                    ? $record->products()->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())->get()
                    : collect();
                $reason = $this->parentReason($source, $type, $category, $record, $products, $lock);
                $media = $reason === null ? $this->approvedMedia($type, $record, $ref, $batch, $package, $attachmentReviews) : null;
                if ($reason === null && $media === null) {
                    $reason = 'foto_existing_belum_terverifikasi';
                }
                $status = $this->status($reason, $record?->status, isset($verification[$ref]));
                $rows[$ref] = $this->row($batch, $category, $type, $source, $record, $status);
                $snapshots[$ref] = [$this->snapshot($record), $media, $products->map(fn (UmkmProduct $item): string => $this->snapshot($item))->all()];
                if ($status === 'ready') {
                    $changes[$ref] = ['type' => $type, 'record' => $record, 'available' => false];
                }
                $names = collect($source['menu_items'] ?? [])->countBy(fn (mixed $item): string => $this->normalize($item['name'] ?? null));
                foreach ($source['menu_items'] ?? [] as $index => $menu) {
                    $menuRef = $ref.'#'.($index + 1);
                    $name = $this->normalize($menu['name'] ?? null);
                    $matches = $products->filter(fn (UmkmProduct $product): bool => $this->normalize($product->name) === $name);
                    $product = $name !== '' && ($names[$name] ?? 0) === 1 && $matches->count() === 1 ? $matches->first() : null;
                    $reason = $this->productReason($menu, $product);
                    $media = $reason === null ? $this->approvedMedia('product', $product, $menuRef, $batch, $package, $attachmentReviews) : null;
                    if ($reason === null && $media === null) {
                        $reason = 'foto_existing_belum_terverifikasi';
                    }
                    if ($reason === null && ! in_array($status, ['ready', 'published'], true)) {
                        $reason = 'induk_belum_layak';
                    }
                    $snapshots[$menuRef] = $media;
                    $decision = $verification[$menuRef] ?? null;
                    $productStatus = $this->status($reason, $product?->status, $decision !== null);
                    $available = isset($decision['availability_evidence']);
                    $rows[$menuRef] = $this->row($batch, $category, 'product', $menu, $product, $productStatus) + [
                        'parent' => $ref, 'availability_confirmed' => $available,
                    ];
                    if ($productStatus === 'ready') {
                        $changes[$menuRef] = ['type' => 'product', 'record' => $product, 'available' => $available];
                    }
                }
            }
        }
        if (array_diff_key($verification, $rows) !== []) {
            throw new DomainException('Daftar verifikasi memuat referensi yang tidak ada dalam paket terpilih.');
        }

        return [
            'report' => [
                'approval' => $this->checksum('publish', [$batches, $manifests, $rows, $snapshots, $verification]),
                'manifests' => $manifests, 'counts' => array_count_values(array_column($rows, 'status')),
                'rows' => $rows, 'applied' => [],
            ],
            'changes' => $changes,
        ];
    }

    private function parent(array $source, string $type, bool $lock): Destination|Umkm|null
    {
        $name = $source['name'] ?? null;
        $slug = is_string($name) ? Str::slug($name) : '';
        if ($slug === '' || strlen($slug) > 180) {
            return null;
        }
        $model = CatalogPhotoImport::TARGETS[$type];

        return $model::withTrashed()->where('slug', $slug)->when($lock, fn ($query) => $query->lockForUpdate())->first();
    }

    private function parentReason(array $source, string $type, mixed $category, Destination|Umkm|null $record, Collection $products, bool $lock): ?string
    {
        if ($this->excluded($source['name'] ?? null) || $this->excluded($source['source_id'])) {
            return 'data_demo_atau_uji';
        }
        if (filled($source['review_blocker'] ?? null) || ($source['status_requested'] ?? 'draft') !== 'draft'
            || ($source['source_verification'] ?? null) === 'rejected'
            || (($source['category_source'] ?? null) === 'kerajinan' && ($source['identity_verified'] ?? null) !== true)) {
            return 'sumber_ditahan';
        }
        if ($record === null) {
            return 'target_tidak_ditemukan';
        }
        if ($record->is_demo || $this->excluded($record->name) || $this->excluded($record->slug)
            || ($record instanceof Umkm ? $record->owner_id : $record->created_by) !== null) {
            return 'data_demo_uji_atau_berpemilik';
        }
        if ($record->trashed() || ! in_array($record->status, ['draft', 'published'], true)
            || ($record->status === 'draft' ? $record->published_at !== null : ($record->published_at === null || $record->published_at->isFuture()))) {
            return 'status_target_tidak_layak';
        }
        $currentCategory = Category::query()->when($lock, fn ($query) => $query->lockForUpdate())->find($record->category_id);
        if (! is_string($category) || $this->excluded($category) || $currentCategory?->slug !== $category || $currentCategory->type !== $type
            || ! $currentCategory->is_active || ($type === 'umkm' && ! isset(PublicCatalog::BUSINESSES[$category]))) {
            return 'kategori_tidak_cocok';
        }
        if ($record->slug !== Str::slug($source['name']) || $this->normalize($record->name) !== $this->normalize($source['name'])
            || $this->normalize($record->address) !== $this->normalize($source['address'] ?? null)) {
            return 'identitas_atau_alamat_berbeda';
        }
        $rules = ['name' => 'required|string|max:150', 'description' => 'required|string|max:10000', 'address' => 'required|string|max:2000', 'district' => 'required|string|max:100'];
        if ($record instanceof Destination) {
            $rules['ticket_price'] = 'nullable|numeric|between:0,9999999999.99|decimal:0,2';
            $sourcePrice = $source['ticket_price_idr'] ?? null;
            if ($sourcePrice !== null && (! is_numeric($sourcePrice) || $record->ticket_price === null || (float) $sourcePrice !== (float) $record->ticket_price)) {
                return 'tarif_berbeda';
            }
        }
        $invalid = Validator::make($record->getAttributes(), $rules)->errors()->keys();
        if ($invalid !== []) {
            return 'data_tidak_lengkap:'.implode(',', $invalid);
        }
        if ($record->status === 'draft' && $products->contains('status', 'published')) {
            return 'produk_terbit_akan_ikut_terbuka';
        }

        return null;
    }

    private function productReason(mixed $menu, ?UmkmProduct $product): ?string
    {
        if (! is_array($menu) || ! is_int($menu['price_idr'] ?? null) || $this->normalize($menu['unit'] ?? null) === ''
            || ($menu['unit_review'] ?? null) === 'needs_evidence') {
            return 'harga_atau_satuan_sumber_belum_lengkap';
        }
        if ($product === null) {
            return 'produk_tidak_cocok_unik';
        }
        if ($this->excluded($product->name) || ! in_array($product->status, ['draft', 'published'], true)) {
            return 'produk_demo_uji_atau_status_tidak_layak';
        }
        if ($product->price_rupiah !== $menu['price_idr'] || $this->normalize($product->unit) !== $this->normalize($menu['unit'])
            || $product->kind !== ($menu['kind'] ?? 'other')) {
            return 'harga_satuan_atau_jenis_berbeda';
        }
        $invalid = Validator::make($product->getAttributes(), [
            'name' => 'required|string|max:150', 'description' => 'nullable|string|max:5000',
            'price_rupiah' => 'required|integer|between:0,4294967295', 'unit' => 'required|string|max:40',
            'kind' => 'required|in:'.implode(',', array_keys(UmkmProduct::KINDS)),
        ])->errors()->keys();

        return $invalid === [] ? null : 'data_tidak_lengkap:'.implode(',', $invalid);
    }

    /** @return list<string>|null */
    private function approvedMedia(string $type, Destination|Umkm|UmkmProduct $record, string $ref, string $batch, CatalogImportPackage $package, Collection $reviews): ?array
    {
        $paths = $record instanceof UmkmProduct
            ? ($record->photo_path === null ? [] : [$record->photo_path])
            : $record->images()->get()->map(fn ($image): ?string => $image->isManagedUpload() ? $image->path : null)->all();
        $fingerprints = [];
        foreach ($paths as $path) {
            $matches = $reviews->get($type.':'.$record->id.':'.$path, collect());
            $review = $matches->count() === 1 ? $matches->first() : null;
            if (! AdminCatalogImages::isManagedPath($path) || ! CatalogPhotoImport::hasApproval($review)
                || $review->batch !== $batch || $review->source_ref !== $ref
                || ($package->images[$review->asset_path]['hash'] ?? null) !== $review->sha256
                || ! $this->matchesPrivateUpload($path, $review->sha256)) {
                return null;
            }
            $fingerprints[] = hash('sha256', serialize((array) $review));
        }

        return $fingerprints;
    }

    private function matchesPrivateUpload(string $path, string $sha256): bool
    {
        $root = realpath(storage_path('app/private'));
        if ($root === false) {
            return false;
        }
        $expected = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path);
        $file = Storage::disk('local')->path($path);
        CatalogImportPackage::assertPrivatePath(dirname($expected));
        clearstatcache(true, $file);
        $size = @filesize($file);

        return realpath($file) === $expected && ! is_link($file) && is_file($file)
            && is_int($size) && $size > 0 && $size <= 4 * 1024 * 1024 && @hash_file('sha256', $file) === $sha256;
    }

    private function excluded(mixed $value): bool
    {
        return is_string($value) && preg_match('/(?:^|-)(?:cireng|demo|uji|tes|test|testing|dummy|qa)(?:-|$)/', Str::slug($value)) === 1;
    }

    private function normalize(mixed $value): string
    {
        return is_string($value) ? Str::lower(Str::squish($value)) : '';
    }

    private function status(?string $reason, ?string $status, bool $verified): string
    {
        return $reason ?? ($status === 'published' ? 'published' : ($verified ? 'ready' : 'menunggu_verifikasi'));
    }

    private function row(string $batch, mixed $category, string $type, mixed $source, Destination|Umkm|UmkmProduct|null $record, string $status): array
    {
        return [
            'batch' => $batch, 'category' => is_string($category) ? $category : null, 'type' => $type,
            'name' => $record?->name ?? (is_string($source['name'] ?? null) ? $source['name'] : null),
            'id' => $record?->id, 'status' => $status,
            'description' => $record?->description,
            'address' => $record instanceof Destination || $record instanceof Umkm ? $record->address : null,
            'district' => $record instanceof Destination || $record instanceof Umkm ? $record->district : null,
            'price' => $record instanceof UmkmProduct ? $record->price_rupiah : ($record instanceof Destination ? $record->ticket_price : (is_int($source['price_idr'] ?? null) ? $source['price_idr'] : null)),
            'unit' => $record instanceof UmkmProduct ? $record->unit : (is_string($source['unit'] ?? null) ? $source['unit'] : null),
        ];
    }

    private function publish(string $type, Destination|Umkm|UmkmProduct $record, bool $available): array
    {
        $fields = ['status' => 'published'] + ($record instanceof UmkmProduct ? ['is_available' => $available] : ['published_at' => now()]);
        $before = array_intersect_key($record->getRawOriginal(), $fields + ['updated_at' => null]);
        $beforeHash = $this->snapshot($record);
        if (! $record->forceFill($fields)->save()) {
            throw new RuntimeException('Publikasi katalog gagal.');
        }

        return ['type' => $type, 'id' => $record->id, 'before' => $before, 'before_hash' => $beforeHash, 'after_hash' => $this->snapshot($record->refresh())];
    }

    private function rollbackPlan(array $entries, string $journal, bool $lock): array
    {
        $productIds = array_column(array_filter($entries, fn (array $entry): bool => $entry['type'] === 'product'), 'id');
        $rows = [];
        $changes = [];
        foreach ($entries as $entry) {
            $model = CatalogPhotoImport::TARGETS[$entry['type']];
            $record = $model::query()->when($lock, fn ($query) => $query->lockForUpdate())->find($entry['id']);
            $hash = $this->snapshot($record);
            $status = match ($hash) {
                $entry['before_hash'] => 'restored',
                $entry['after_hash'] => 'rollback',
                default => 'conflict',
            };
            if ($status === 'rollback' && $record instanceof Umkm
                && $record->products()->where('status', 'published')->whereNotIn('id', $productIds)->when($lock, fn ($query) => $query->lockForUpdate())->first() !== null) {
                $status = 'conflict';
            }
            $ref = $entry['source'];
            $rows[$ref] = ['type' => $entry['type'], 'id' => $entry['id'], 'name' => $record?->name, 'status' => $status];
            if ($status === 'rollback') {
                $changes[$ref] = [$record, $entry['before']];
            }
        }

        return [
            'report' => [
                'approval' => $this->checksum('rollback', [$journal, $entries, $rows]), 'journal' => $journal,
                'counts' => array_count_values(array_column($rows, 'status')), 'rows' => $rows, 'applied' => [],
            ],
            'changes' => $changes,
        ];
    }

    private function snapshot(Destination|Umkm|UmkmProduct|null $record): ?string
    {
        if ($record === null) {
            return null;
        }
        $values = $record->getRawOriginal();
        ksort($values);

        return hash('sha256', serialize($values));
    }

    private function checksum(string $action, array $data): string
    {
        return hash('sha256', serialize([$action, CatalogPublicationFiles::database(), $data]));
    }

    private function assertApproval(string $expected, string $approval): void
    {
        if (! hash_equals($expected, $approval)) {
            throw new DomainException('Rencana berubah. Jalankan dry run lagi.');
        }
    }
}
