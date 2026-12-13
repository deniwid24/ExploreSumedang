<?php

namespace Tests\Concerns;

use App\CatalogPhotoImport;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

trait BuildsCatalogPhotoPackage
{
    private const BATCH = 'catalog-photo-review-test';

    private const PHOTO = 'images/galeri.png';

    private function isolatePhotoStorage(): void
    {
        $temporary = storage_path('framework/testing/photo-review-'.Str::uuid());
        $this->app->useStoragePath($temporary);
        config(['filesystems.disks.local.root' => storage_path('app/private'), 'filesystems.disks.public.root' => storage_path('app/public')]);
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($temporary));
    }

    /** @param array<string, string> $photos */
    private function writePhotoPackage(array $records, array $photos, string $batch = self::BATCH): void
    {
        $folder = storage_path('app/private/'.$batch);
        File::ensureDirectoryExists($folder.'/images');
        $assets = [];
        $manifest = [];
        foreach ($photos as $path => $contents) {
            File::put($folder.'/'.$path, $contents);
            $hash = hash('sha256', $contents);
            $assets[] = ['path' => $path, 'sha256' => $hash, 'width' => 1, 'height' => 1, 'bytes' => strlen($contents), 'rights_status' => 'approved'];
            $manifest[] = $hash.'  '.$path;
        }
        $json = json_encode(['format_version' => 1, 'records' => $records, 'assets' => $assets], JSON_THROW_ON_ERROR);
        File::put($folder.'/catalog.json', $json);
        File::put($folder.'/manifest.sha256', implode("\n", [...$manifest, hash('sha256', $json).'  catalog.json'])."\n");
    }

    private function photoReport(array $options = []): array
    {
        $exit = Artisan::call('app:review-catalog-photos', ['package' => self::BATCH, '--json' => true, '--no-interaction' => true] + $options);
        $output = Artisan::output();
        $this->assertSame(0, $exit, $output);

        return json_decode($output, true, flags: JSON_THROW_ON_ERROR);
    }

    private function applyPhotoPlan(array $options = []): array
    {
        $plan = $this->photoReport($options);

        return $this->photoReport($options + ['--apply' => true, '--approve' => $plan['approval']]);
    }

    private function reviewId(string $path = self::PHOTO): int
    {
        return DB::table(CatalogPhotoImport::TABLE)->where(['batch' => self::BATCH, 'asset_path' => $path])->sole()->id;
    }

    private function approvalFields(int $id, string $origin, string $evidence): array
    {
        $page = $this->get(route('admin.catalog-photo-reviews.show', $id))->assertOk();

        return ['revision' => $page->viewData('revision'), 'origin' => $origin, 'rights_evidence' => $evidence, 'confirmed' => '1'];
    }

    private function png(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRBsAAAAASUVORK5CYII=');
    }
}
