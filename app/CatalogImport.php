<?php

namespace App;

use App\Http\AdminCatalog;
use App\Http\AdminCatalogImages;
use App\Http\PublicCatalog;
use App\Models\Category;
use App\Models\Destination;
use App\Models\Umkm;
use App\Models\UmkmProduct;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final class CatalogImport
{
    public function __construct(private AdminCatalogImages $images) {}

    /** @param list<string> $updateSources */
    public function run(CatalogImportPackage $package, ?string $destinationCategory, ?string $bungkengCategory, array $updateSources, bool $copyPhotos, ?string $approval): array
    {
        if ($approval === null) {
            return $this->plan($package, $destinationCategory, $bungkengCategory, $updateSources, $copyPhotos, false);
        }

        $written = [];
        $readyToCommit = false;
        try {
            return DB::transaction(function () use ($package, $destinationCategory, $bungkengCategory, $updateSources, $copyPhotos, $approval, &$written, &$readyToCommit): array {
                $plan = $this->plan($package, $destinationCategory, $bungkengCategory, $updateSources, $copyPhotos, true);
                if (! hash_equals($plan['approval'], $approval)) {
                    throw new DomainException('Rencana berubah atau persetujuan salah. Jalankan dry run lagi.');
                }

                $plan['applied'] = $this->persist($plan['changes'], $written);
                $readyToCommit = true;

                return $plan;
            });
        } catch (Throwable $error) {
            if ($readyToCommit) {
                throw new RuntimeException('Hasil commit perlu diperiksa sebelum menghapus file.', previous: $error);
            }
            foreach ($written as $path) {
                $this->images->deleteFile($path);
            }

            throw $error;
        }
    }

    /** @param list<string> $updateSources */
    private function plan(CatalogImportPackage $package, ?string $destinationCategory, ?string $bungkengCategory, array $updateSources, bool $copyPhotos, bool $lock): array
    {
        $categories = Category::query()->whereIn('slug', array_filter([$destinationCategory, ...array_keys(PublicCatalog::BUSINESSES)]))
            ->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())->get()->keyBy('slug');
        $groups = [];
        $reports = [];
        $changes = [];
        $ids = [];
        foreach ($package->records as $index => $row) {
            $source = $row['source_id'] ?? null;
            $category = $row['category_source'] ?? null;
            $slug = is_string($row['name'] ?? null) ? Str::slug($row['name']) : '';
            if (! is_array($row) || ! is_string($source) || ! preg_match('/\A[a-z0-9][a-z0-9_-]{0,63}\z/', $source)
                || ! is_string($category) || ! in_array($category, ['wisata', ...array_keys(PublicCatalog::BUSINESSES)], true)
                || $slug === '' || strlen($slug) > 180 || str_starts_with($slug, 'demo-')
                || ($row['status_requested'] ?? 'draft') !== 'draft'
                || ! CatalogImportPackage::isList($row['images'] ?? [], 36) || ! CatalogImportPackage::isList($row['menu_items'] ?? [], 80)) {
                $reports[] = $this->item('unknown', 'row-'.($index + 1), 'record', 'invalid', ['struktur_identitas_atau_status']);

                continue;
            }
            if (isset($ids[$source])) {
                throw new DomainException('source_id ganda. Perbaiki paket sebelum mengimpor.');
            }
            $ids[$source] = true;
            $groups[($category === 'wisata' ? 'destination:' : 'umkm:').$slug][] = $row;
        }
        if (array_diff($updateSources, array_keys($ids))) {
            throw new DomainException('Opsi update-draft harus menunjuk source_id valid pada paket.');
        }

        foreach ($groups as $rows) {
            $row = $rows[0];
            $pending = [];
            if (count($rows) > 1) {
                $merged = $this->mergeBungkeng($rows, $bungkengCategory);
                if ($merged === null) {
                    foreach ($rows as $duplicate) {
                        $reports[] = $this->item($duplicate['category_source'], $duplicate['source_id'], 'record', 'duplicate', ['identitas_perlu_diperiksa']);
                    }

                    continue;
                }
                [$row, $alias, $pending] = $merged;
                $reports[] = $this->item($alias['category_source'], $alias['source_id'], 'record', 'duplicate', ['digabung_ke_'.$row['source_id']]);
            }

            $source = $row['source_id'];
            $category = $row['category_source'];
            $destination = $category === 'wisata';
            $categoryModel = $categories->get($destination ? ($destinationCategory ?? '') : $category);
            $attributes = $this->attributes($row, $categoryModel?->id, $destination);
            $problems = $this->problems($attributes, $row, $destination);
            if (! $categoryModel?->is_active || $categoryModel->type !== ($destination ? 'destination' : 'umkm') || str_starts_with($categoryModel->slug, 'demo-')) {
                $problems[] = 'kategori_aktif_sesuai_tipe';
            }
            if ($category === 'kerajinan' && ($row['identity_verified'] ?? false) !== true) {
                $problems[] = 'identitas_usaha_kerajinan';
            }
            array_push($problems, ...$pending);

            $status = $problems === [] ? 'created' : 'skipped';
            $existing = null;
            if ($status === 'created') {
                $model = $destination ? Destination::class : Umkm::class;
                $matches = $model::withTrashed()->where(function ($query) use ($attributes): void {
                    $query->whereRaw('LOWER(slug) = ?', [$attributes['slug']])->orWhereRaw('LOWER(name) = ?', [Str::lower($attributes['name'])]);
                })->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())->get();
                if ($matches->isNotEmpty()) {
                    $candidate = $matches->first();
                    $actor = $destination ? 'created_by' : 'owner_id';
                    if ($matches->count() === 1 && in_array($source, $updateSources, true) && ! $candidate->trashed()
                        && $candidate->status === 'draft' && $candidate->published_at === null && $candidate->$actor === null
                        && $candidate->slug === $attributes['slug'] && $this->sameIdentity($candidate, $attributes)) {
                        $existing = $candidate;
                        $attributes = array_filter($attributes, static fn (mixed $value): bool => $value !== null);
                        $candidate->fill($attributes);
                        $status = $candidate->isDirty() ? 'updated' : 'skipped';
                        if ($status === 'skipped') {
                            $problems[] = 'draf_sudah_sesuai';
                        }
                    } else {
                        $status = 'duplicate';
                        $problems[] = 'nama_atau_slug_sudah_ada_termasuk_arsip';
                    }
                }
            }

            $canWrite = in_array($status, ['created', 'updated'], true) || $existing !== null;
            $photos = [];
            foreach (array_unique(array_filter($row['images'] ?? [], CatalogImportPackage::isImagePath(...))) as $path) {
                $image = $this->photo($package, $reports, $row, $path, $copyPhotos && $status === 'created' && count($photos) < 12);
                if ($image !== null) {
                    $photos[] = $image;
                }
            }
            foreach ($row['images'] ?? [] as $path) {
                if (! CatalogImportPackage::isImagePath($path)) {
                    $reports[] = $this->item($category, $source, 'photo', 'invalid', ['path_foto_terlarang']);
                }
            }

            $products = $this->products($package, $reports, $row, $destination, $canWrite, $existing, $copyPhotos);
            if ($existing !== null && $status === 'skipped' && $products !== []) {
                $status = 'updated';
                $problems = [];
            }
            if (! empty($row['contact_as_supplied'])) {
                $problems[] = 'kontak_ditahan_untuk_verifikasi';
            }
            $reports[] = $this->item($category, $source, 'record', $status, $problems);
            if (in_array($status, ['created', 'updated'], true)) {
                $changes[] = [
                    'source' => $source, 'destination' => $destination, 'id' => $existing?->id,
                    'before' => $existing?->getRawOriginal(), 'attributes' => $attributes, 'photos' => $photos, 'products' => $products,
                ];
            }
        }

        $approval = hash('sha256', serialize([
            $package->checksum, DB::getDriverName(), DB::getDatabaseName(), DB::getConfig('host'), DB::getConfig('port'),
            $destinationCategory, $bungkengCategory, $updateSources, $copyPhotos, $reports, $changes,
        ]));

        return ['manifest' => $package->checksum, 'approval' => $approval, 'reports' => $reports, 'changes' => $changes];
    }

    /** @param list<array<string, mixed>> $rows */
    private function mergeBungkeng(array $rows, ?string $category): ?array
    {
        if (count($rows) !== 2) {
            return null;
        }
        usort($rows, fn (array $first, array $second): int => $first['category_source'] <=> $second['category_source']);
        [$main, $alias] = $rows;
        if ($main['category_source'] !== 'kuliner' || $alias['category_source'] !== 'oleh-oleh' || Str::slug($main['name']) !== 'tahu-bungkeng') {
            return null;
        }
        foreach ($rows as $row) {
            if (! is_string($row['address'] ?? null) || ! preg_match('/\bsebelas april no 53\b.*\bkotakaler\b.*\bsumedang utara\b/', $this->normalize($row['address']))) {
                return null;
            }
        }

        $pending = $category === null ? ['pilih_kategori_tahu_bungkeng'] : [];
        foreach (['description', 'district', 'product_summary', 'opening_hours', 'opening_hours_by_day', 'latitude', 'longitude'] as $field) {
            $value = $main[$field] ?? null;
            $alternate = $alias[$field] ?? null;
            if ($alternate !== null && $alternate !== '' && $value !== null && $value !== '' && $value !== $alternate) {
                $pending[] = 'konflik_sumber_'.$field;
            }
            $main[$field] = $value === null || $value === '' ? $alternate : $value;
        }
        $main['category_source'] = $category ?? 'kuliner';
        $main['contact_as_supplied'] = $main['contact_as_supplied'] ?? $alias['contact_as_supplied'] ?? null;
        $main['images'] = [...($main['images'] ?? []), ...($alias['images'] ?? [])];
        $main['menu_items'] = [...($main['menu_items'] ?? []), ...($alias['menu_items'] ?? [])];

        return [$main, $alias, $pending];
    }

    /** @param  array<string, mixed>  $row */
    private function attributes(array $row, ?int $category, bool $destination): array
    {
        $district = $row['district'] ?? null;
        if ($district === null && is_string($row['address'] ?? null) && preg_match('/\b(?:Kecamatan\s+|Kec\.\s*)([^,\r\n]+)/iu', $row['address'], $match)) {
            $district = trim($match[1], " .\t");
            $district = preg_replace('/\ASumedang Sel\z/i', 'Sumedang Selatan', $district);
        }

        return [
            'category_id' => $category, 'name' => $row['name'], 'slug' => Str::slug($row['name']),
            'summary' => $row['product_summary'] ?? null, 'description' => $row['description'] ?? null,
            'address' => $row['address'] ?? null, 'district' => $district,
            'latitude' => $row['latitude'] ?? null, 'longitude' => $row['longitude'] ?? null,
            'opening_hours' => $row['opening_hours_by_day'] ?? $this->openingHours($row['opening_hours'] ?? null),
        ] + ($destination ? ['ticket_price' => $row['ticket_price_idr'] ?? null] : []);
    }

    /** @param array<string, mixed> $attributes
     * @param  array<string, mixed>  $row
     * @return list<string>
     */
    private function problems(array $attributes, array $row, bool $destination): array
    {
        $rules = [
            'name' => 'required|string|max:150', 'summary' => 'nullable|string|max:300',
            'description' => 'required|string|max:10000', 'address' => 'required|string|max:2000', 'district' => 'required|string|max:100',
            'latitude' => 'nullable|required_with:longitude|numeric|between:-90,90|decimal:0,7',
            'longitude' => 'nullable|required_with:latitude|numeric|between:-180,180|decimal:0,7',
            'opening_hours' => 'nullable|array:'.implode(',', array_keys(AdminCatalog::DAYS)),
            'opening_hours.*' => 'nullable|string|max:120',
        ];
        if ($destination) {
            $rules['ticket_price'] = 'nullable|numeric|between:0,9999999999.99|decimal:0,2';
        }
        $problems = array_keys(Validator::make($attributes, $rules)->errors()->getMessages());
        if (! empty($row['opening_hours']) && empty($attributes['opening_hours'])) {
            $problems[] = 'opening_hours_perlu_pemetaan';
        }

        return $problems;
    }

    /** @return array<string, string>|null */
    private function openingHours(mixed $value): ?array
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }
        $days = array_keys(AdminCatalog::DAYS);
        $names = array_map(static fn (string $name): string => strtolower($name), array_values(AdminCatalog::DAYS));
        $pattern = implode('|', array_replace($names, [4 => "jum[’']?at"]));
        $hours = [];
        foreach (preg_split('/,\s*(?='.$pattern.')/iu', trim($value)) as $clause) {
            if (! preg_match('/\A('.$pattern.')(?:\s*([-–—]|dan)\s*('.$pattern.'))?\s*,?\s*(?:dari\s+)?(?:pukul\s+)?(buka 24 jam|(?:[01]?\d|2[0-3])[.:][0-5]\d\s*[-–—]\s*(?:[01]?\d|2[0-3])[.:][0-5]\d)\z/iu', $clause, $matches)) {
                return null;
            }
            $first = array_search(str_replace(['’', "'"], '', Str::lower($matches[1])), $names, true);
            $last = $matches[3] === '' ? $first : array_search(str_replace(['’', "'"], '', Str::lower($matches[3])), $names, true);
            if ($first === false || $last === false || $first > $last) {
                return null;
            }
            $indices = Str::lower($matches[2]) === 'dan' ? array_unique([$first, $last]) : range($first, $last);
            foreach ($indices as $index) {
                if (isset($hours[$days[$index]])) {
                    return null;
                }
                $hours[$days[$index]] = $matches[4];
            }
        }

        return $hours;
    }

    /** @param  array<string, mixed>  $row */
    private function products(CatalogImportPackage $package, array &$reports, array $row, bool $destination, bool $canWrite, Destination|Umkm|null $existing, bool $copyPhotos): array
    {
        $seen = $existing instanceof Umkm ? $existing->products()->pluck('name')->map($this->normalize(...))->all() : [];
        $products = [];
        foreach ($row['menu_items'] ?? [] as $index => $product) {
            $source = $row['source_id'].'#'.($index + 1);
            $attributes = [
                'name' => $product['name'] ?? null, 'description' => $product['description'] ?? null,
                'price_rupiah' => $product['price_idr'] ?? null, 'unit' => $product['unit'] ?? null,
                'kind' => $product['kind'] ?? 'other', 'is_available' => $product['is_available'] ?? false, 'status' => 'draft',
            ];
            $issues = array_keys(Validator::make($attributes, [
                'name' => 'required|string|max:150', 'description' => 'nullable|string|max:5000',
                'price_rupiah' => 'required|integer|between:0,4294967295', 'unit' => 'required|string|max:40',
                'kind' => 'required|in:'.implode(',', array_keys(UmkmProduct::KINDS)), 'is_available' => 'required|boolean',
            ])->errors()->getMessages());
            $status = 'skipped';
            if (! is_array($product) || $destination) {
                $status = 'invalid';
                $issues[] = 'produk_hanya_pada_umkm';
            } elseif (! $canWrite) {
                $issues[] = 'induk_belum_layak';
            } elseif ($issues === []) {
                $key = $this->normalize($attributes['name']);
                if (in_array($key, $seen, true)) {
                    $status = 'duplicate';
                    $issues[] = 'nama_produk_sudah_ada';
                } else {
                    $status = 'created';
                    $seen[] = $key;
                }
            }
            $reports[] = $this->item($row['category_source'], $source, 'product', $status, $issues);
            $photo = isset($product['image']) ? $this->photo($package, $reports, ['source_id' => $source, 'category_source' => $row['category_source']], $product['image'], $copyPhotos && $status === 'created') : null;
            if ($status === 'created') {
                $products[] = ['attributes' => $attributes, 'photo' => $photo];
            }
        }

        return $products;
    }

    private function photo(CatalogImportPackage $package, array &$reports, array $row, mixed $path, bool $mayCopy): ?array
    {
        $image = CatalogImportPackage::isImagePath($path) ? ($package->images[$path] ?? []) : [];
        [$status, $reason] = match (true) {
            isset($image['problem']) => ['invalid', $image['problem']],
            ! isset($image['path']) => ['invalid', 'path_atau_metadata_foto_tidak_valid'],
            ! $image['approved'] => ['skipped', 'hak_foto_belum_disetujui'],
            ! $mayCopy => ['skipped', 'salin_foto_tidak_dipilih_induk_tidak_layak_atau_galeri_penuh'],
            default => ['created', 'salin_ke_disk_privat'],
        };
        $report = $this->item($row['category_source'], $row['source_id'], 'photo', $status, [$reason]);
        $reports[] = $report + (CatalogImportPackage::isImagePath($path) ? ['asset' => $path] : []);

        return $status === 'created' ? $image : null;
    }

    private function sameIdentity(Destination|Umkm $record, array $attributes): bool
    {
        return $this->normalize($record->name) === $this->normalize($attributes['name'])
            && $this->normalize($record->address) === $this->normalize($attributes['address']);
    }

    private function normalize(string $value): string
    {
        return trim(preg_replace('/[^\pL\pN]+/u', ' ', Str::lower($value)));
    }

    /** @param list<string> $reasons
     * @return array{category: string, source: string, kind: string, status: string, reasons: list<string>}
     */
    private function item(string $category, string $source, string $kind, string $status, array $reasons): array
    {
        return compact('category', 'source', 'kind', 'status', 'reasons');
    }

    /**
     * @param  list<array<string, mixed>>  $changes
     * @param  list<string>  $written
     * @return list<array<string, mixed>>
     */
    private function persist(array $changes, array &$written): array
    {
        $applied = [];
        foreach ($changes as $change) {
            $model = $change['destination'] ? Destination::class : Umkm::class;
            $record = $change['id'] === null ? new $model : $model::findOrFail($change['id']);
            $record->fill($change['attributes']);
            if (! $record->save()) {
                throw new RuntimeException('Data katalog tidak dapat disimpan.');
            }
            $attachments = [];
            foreach ($change['photos'] as $photo) {
                $path = $this->storePhoto($photo, $written);
                $this->images->attach($record, $path, null);
                $attachments[] = $path;
            }
            $productIds = [];
            foreach ($change['products'] as $data) {
                $item = $record->products()->make($data['attributes']);
                if ($data['photo'] !== null) {
                    $item->photo_path = $this->storePhoto($data['photo'], $written);
                    $attachments[] = $item->photo_path;
                }
                if (! $item->save()) {
                    throw new RuntimeException('Produk tidak dapat disimpan.');
                }
                $productIds[] = $item->id;
            }
            $applied[] = ['source' => $change['source'], 'table' => $record->getTable(), 'id' => $record->id,
                'status' => $change['id'] === null ? 'created' : 'updated', 'product_ids' => $productIds, 'private_paths' => $attachments];
        }

        return $applied;
    }

    /** @param array{path: string, hash: string, approved: bool} $image
     * @param  list<string>  $written
     */
    private function storePhoto(array $image, array &$written): string
    {
        CatalogImportPackage::assertUnchangedImage($image);
        $disk = Storage::disk('local');
        $root = realpath(storage_path('app/private'));
        $uploadDir = $disk->path('catalog-uploads');
        if ($root === false || realpath($disk->path('')) !== $root || is_link($uploadDir)
            || (is_dir($uploadDir) && realpath($uploadDir) !== $root.DIRECTORY_SEPARATOR.'catalog-uploads')) {
            throw new RuntimeException('Disk unggahan privat tidak aman.');
        }

        $path = $this->images->store(new UploadedFile($image['path'], basename($image['path']), test: true));
        $written[] = $path;
        if (@hash_file('sha256', $disk->path($path)) !== $image['hash']) {
            throw new RuntimeException('Checksum salinan foto privat tidak cocok.');
        }

        return $path;
    }
}
