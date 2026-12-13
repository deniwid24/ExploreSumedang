<?php

namespace App\Console\Commands;

use App\CatalogPhotoImport;
use App\CatalogPublication;
use DomainException;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Throwable;

class PublishCatalog extends Command
{
    private const BATCHES = [
        'ExploreSumedang-katalog-v307b-wisata-alam' => 'wisata-alam',
        'ExploreSumedang-katalog-v307b-rekreasi' => 'rekreasi',
        'ExploreSumedang-katalog-v307b-umkm' => null,
    ];

    protected $signature = 'app:publish-catalog
        {--batch=* : Pilih paket privat dengan format paket atau paket:slug-wisata. Default tiga batch V3.0.7B}
        {--verify= : Nama JSON konfirmasi operator di storage/app/private}
        {--photos : Tinjau dan pasang sekaligus foto yang sudah disetujui admin}
        {--rollback : Rencanakan pemulihan status publikasi dari jurnal}
        {--journal= : Nama JSON jurnal privat untuk publikasi atau rollback}
        {--apply : Terapkan rencana yang sudah ditinjau}
        {--approve= : Checksum persetujuan dari dry run mode yang sama}
        {--json : Cetak laporan untuk ditinjau atau disimpan secara privat}';

    protected $description = 'Tinjau draf V3.0.7B, pasang foto berizin, atau publikasikan katalog existing yang telah diverifikasi';

    public function handle(CatalogPublication $publication, CatalogPhotoImport $photos): int
    {
        $apply = (bool) $this->option('apply');
        $approval = $this->option('approve');
        $rollback = (bool) $this->option('rollback');
        $attach = (bool) $this->option('photos');
        $verify = $this->option('verify');
        $journal = $this->option('journal');
        $batches = $this->option('batch');

        if (($apply && (! is_string($approval) || ! preg_match('/\A[a-f0-9]{64}\z/', $approval))) || (! $apply && $approval !== null)) {
            $this->error('Apply memerlukan --apply dan --approve dengan checksum dry run.');

            return self::INVALID;
        }
        if (($rollback && ($attach || $verify !== null || $batches !== [] || $journal === null))
            || ($attach && ($verify !== null || $journal !== null))
            || (! $rollback && ! $attach && $apply && ($verify === null || $journal === null))) {
            $this->error('Mode atau opsi tidak sesuai. Publikasi memerlukan --verify dan --journal. Rollback memerlukan --journal.');

            return self::INVALID;
        }

        try {
            $plan = match (true) {
                $rollback => $publication->rollback($journal, $approval),
                $attach => $photos->runBulkAttachment($this->batches($batches), $approval),
                default => $publication->run($this->batches($batches), $verify, $journal, $approval),
            };
        } catch (DomainException|InvalidArgumentException $error) {
            $this->error($error->getMessage());

            return self::INVALID;
        } catch (Throwable) {
            $this->error('Proses gagal. Periksa database, jurnal privat, dan media batch sebelum retry.');

            return self::FAILURE;
        }

        $report = ['mode' => $apply ? 'apply' : 'dry-run', 'action' => $rollback ? 'rollback' : ($attach ? 'photos' : 'publish')] + $plan;
        if ($this->option('json')) {
            $this->line(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));

            return self::SUCCESS;
        }
        if ($attach) {
            $this->table(['Kategori', 'Status foto', 'Jumlah'], collect($report['counts'])->flatMap(
                fn (array $statuses, string $category): array => array_map(fn (string $status, int $count): array => [$category, $status, $count], array_keys($statuses), $statuses),
            )->all());
        } else {
            $rows = [];
            foreach ($report['rows'] as $ref => $row) {
                $rows[] = [$ref, $row['category'] ?? $row['type'], $row['name'], $row['price'] ?? null, $row['unit'] ?? null, $row['status']];
            }
            $this->table(['Sumber', 'Kategori/Jenis', 'Nama', 'Harga', 'Satuan', 'Status'], $rows);
        }
        $this->line('Ringkasan '.json_encode($report['counts'], JSON_THROW_ON_ERROR));
        $this->line('Checksum persetujuan '.$report['approval']);
        if (isset($report['journal'])) {
            $this->line('Jurnal privat '.$report['journal']);
        }
        if ($apply) {
            $this->line('Diterapkan '.count($report['applied']));
        }

        return self::SUCCESS;
    }

    /** @param list<string> $options
     * @return array<string, ?string>
     */
    private function batches(array $options): array
    {
        if ($options === []) {
            return self::BATCHES;
        }
        if (count($options) > count(self::BATCHES)) {
            throw new InvalidArgumentException('Pilih maksimal tiga batch katalog.');
        }
        $batches = [];
        foreach ($options as $entry) {
            [$batch, $category] = array_pad(explode(':', $entry, 2), 2, null);
            if (array_key_exists($batch, $batches) || ($category !== null && ! preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $category))) {
                throw new InvalidArgumentException('Paket ganda atau slug kategori wisata tidak valid.');
            }
            $batches[$batch] = $category ?? self::BATCHES[$batch] ?? null;
        }

        return $batches;
    }
}
