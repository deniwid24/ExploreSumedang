<?php

namespace App\Console\Commands;

use App\CatalogPhotoImport;
use DomainException;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Throwable;

class ReviewCatalogPhotos extends Command
{
    protected $signature = 'app:review-catalog-photos
        {package : Nama folder paket di storage/app/private}
        {--destination-category= : Slug kategori wisata untuk pemetaan}
        {--attach : Rencanakan pemasangan foto yang telah disetujui pada draf existing}
        {--apply : Terapkan rencana yang sudah diperiksa}
        {--approve= : Kode dari dry run dengan paket, kategori dan mode yang sama}
        {--json : Tampilkan laporan secara terstruktur}';

    protected $description = 'Daftarkan foto paket privat untuk review admin dan pasang foto berizin ke draf existing';

    public function handle(CatalogPhotoImport $import): int
    {
        $apply = (bool) $this->option('apply');
        $approval = $this->option('approve');
        $category = $this->option('destination-category');
        $attach = (bool) $this->option('attach');
        $batch = (string) $this->argument('package');

        if (($apply && (! is_string($approval) || ! preg_match('/\A[a-f0-9]{64}\z/', $approval))) || (! $apply && $approval !== null)) {
            $this->error('Apply memerlukan --apply dan --approve dengan kode dari dry run.');

            return self::INVALID;
        }
        if ($category !== null && ! preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $category)) {
            $this->error('Opsi kategori tidak valid.');

            return self::INVALID;
        }

        try {
            $plan = $import->run($batch, $category, $attach, $approval);
        } catch (DomainException|InvalidArgumentException $error) {
            $this->error($error->getMessage());

            return self::INVALID;
        } catch (Throwable) {
            $this->error('Review foto gagal. Periksa status database dan media privat sebelum mengulang.');

            return self::FAILURE;
        }

        $report = [
            'mode' => $apply ? 'apply' : 'dry-run',
            'action' => $attach ? 'attach' : 'register',
            'batch' => $batch,
            'manifest_sha256' => $plan['manifest'],
            'approval' => $plan['approval'],
            'counts' => array_count_values(array_column($plan['rows'], 'status')),
            'rows' => $plan['rows'],
            'applied' => $plan['applied'] ?? [],
        ];

        if ($this->option('json')) {
            $this->line(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));

            return self::SUCCESS;
        }

        $this->table(['Foto', 'Sumber', 'Target', 'Status'], array_map(static fn (array $row): array => [
            $row['asset_path'], $row['source_ref'], $row['target_name'], $row['status'],
        ], $report['rows']));
        $this->line('Manifest SHA-256 '.$report['manifest_sha256']);
        $this->line('Kode persetujuan '.$report['approval']);
        if ($report['applied'] !== []) {
            $this->table(['Review', 'Jenis target', 'ID target', 'Foto privat'], array_map('array_values', $report['applied']));
        }

        return self::SUCCESS;
    }
}
