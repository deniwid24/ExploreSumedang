<?php

namespace App\Console\Commands;

use App\CatalogImport;
use App\CatalogImportPackage;
use DomainException;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Throwable;

class ImportCatalog extends Command
{
    protected $signature = 'app:import-catalog
        {package : Nama folder paket di storage/app/private}
        {--destination-category= : Slug kategori wisata yang telah disetujui}
        {--bungkeng-category= : Kategori utama Tahu Bungkeng (kuliner atau oleh-oleh)}
        {--update-draft=* : Source ID draf yang boleh diperbarui}
        {--copy-approved-photos : Salin foto yang telah diperiksa haknya ke disk privat}
        {--apply : Terapkan rencana yang telah disetujui}
        {--approve= : Kode persetujuan dari dry run dengan opsi yang sama}
        {--json : Tampilkan laporan JSON tanpa kontak atau isi sumber}';

    protected $description = 'Validasi paket katalog privat dan impor entri sebagai draf setelah persetujuan';

    public function handle(CatalogImport $import): int
    {
        $apply = (bool) $this->option('apply');
        $approval = $this->option('approve');
        $destination = $this->option('destination-category');
        $bungkeng = $this->option('bungkeng-category');

        if (($apply && (! is_string($approval) || ! preg_match('/\A[a-f0-9]{64}\z/', $approval))) || (! $apply && $approval !== null)) {
            $this->error('Apply memerlukan --apply dan --approve dengan kode persetujuan dry run.');

            return self::INVALID;
        }
        if (($destination !== null && ! preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $destination))
            || ($bungkeng !== null && ! in_array($bungkeng, ['kuliner', 'oleh-oleh'], true))) {
            $this->error('Opsi kategori tidak valid.');

            return self::INVALID;
        }

        try {
            $package = CatalogImportPackage::open((string) $this->argument('package'));
            $plan = $import->run($package, $destination, $bungkeng, $this->option('update-draft'), (bool) $this->option('copy-approved-photos'), $approval);
        } catch (InvalidArgumentException|DomainException $error) {
            $this->error($error->getMessage());

            return self::INVALID;
        } catch (Throwable) {
            $this->error('Import gagal. Periksa status database dan unggahan batch sebelum mengulang.');

            return self::FAILURE;
        }

        $this->showReport($plan, $apply);

        return self::SUCCESS;
    }

    /** @param array<string, mixed> $plan */
    private function showReport(array $plan, bool $apply): void
    {
        $counts = [];
        foreach ($plan['reports'] as $row) {
            $category = $row['category'];
            $kind = $row['kind'];
            $counts[$category][$kind] ??= array_fill_keys(['created', 'updated', 'skipped', 'duplicate', 'invalid'], 0);
            $counts[$category][$kind][$row['status']]++;
        }

        $report = [
            'mode' => $apply ? 'apply' : 'dry-run', 'manifest_sha256' => $plan['manifest'],
            'approval' => $plan['approval'], 'counts' => $counts, 'rows' => $plan['reports'], 'applied' => $plan['applied'] ?? [],
        ];
        if ($this->option('json')) {
            $this->line(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

            return;
        }

        $this->info($apply ? 'Import draf selesai.' : 'Dry run. Created dan updated adalah rencana perubahan.');
        $this->table(['Kategori', 'Sumber', 'Jenis', 'Status', 'Alasan'], array_map(fn (array $row): array => [
            $row['category'], $row['source'], $row['kind'], $row['status'], implode(', ', $row['reasons']),
        ], $report['rows']));
        $this->line('Manifest SHA-256 '.$plan['manifest']);
        $this->line('Kode persetujuan '.$plan['approval']);
        if ($apply && $report['applied'] !== []) {
            $this->table(['Sumber', 'Tabel', 'ID', 'Status', 'Produk', 'Foto privat'], array_map(fn (array $row): array => [
                $row['source'], $row['table'], $row['id'], $row['status'], implode(', ', $row['product_ids']), implode(', ', $row['private_paths']),
            ], $report['applied']));
        }
    }
}
