<?php

namespace App;

use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use JsonException;
use RuntimeException;

final class CatalogPublicationFiles
{
    /** @return array<string, array<string, string>> */
    public function verification(?string $name): array
    {
        if ($name === null) {
            return [];
        }

        $entries = $this->read($name);
        foreach ($entries as $ref => $entry) {
            if (! is_string($ref) || ! preg_match('/\A[a-z0-9][a-z0-9_-]{0,63}(?:#[1-9][0-9]?)?\z/', $ref)
                || ! is_array($entry) || ! $this->validEvidence($entry['evidence'] ?? null)
                || array_diff(array_keys($entry), ['evidence', 'availability_evidence']) !== []
                || (array_key_exists('availability_evidence', $entry)
                    && (! str_contains($ref, '#') || ! $this->validEvidence($entry['availability_evidence'])))) {
                throw new InvalidArgumentException('Daftar verifikasi tidak valid. Periksa referensi sumber dan bukti.');
            }
        }

        return $entries;
    }

    public function createJournal(string $name, array $entries): void
    {
        $path = $this->path($name);
        $payload = json_encode(['database' => self::database(), 'entries' => $entries], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $contents = json_encode(['payload' => $payload, 'signature' => $this->signature($payload)], JSON_THROW_ON_ERROR);
        $previous = umask(0077);
        try {
            $file = @fopen($path, 'xb');
        } finally {
            umask($previous);
        }
        if ($file === false) {
            throw new DomainException('Jurnal sudah ada atau tidak dapat dibuat. Gunakan nama jurnal baru setelah memeriksa status batch.');
        }
        try {
            if (fwrite($file, $contents) !== strlen($contents) || ! fflush($file) || ! fsync($file)) {
                throw new RuntimeException('Jurnal publikasi gagal disimpan.');
            }
        } finally {
            fclose($file);
        }
    }

    public function journal(string $name): array
    {
        $envelope = $this->read($name);
        if (! is_string($envelope['payload'] ?? null) || ! is_string($envelope['signature'] ?? null)
            || ! hash_equals($this->signature($envelope['payload']), $envelope['signature'])) {
            throw new DomainException('Tanda tangan jurnal tidak valid.');
        }
        $data = json_decode($envelope['payload'], true, flags: JSON_THROW_ON_ERROR);
        if ($data['database'] !== self::database()) {
            throw new DomainException('Jurnal berasal dari database lain.');
        }

        return $data['entries'];
    }

    public static function database(): string
    {
        return hash('sha256', serialize([DB::getDriverName(), DB::getDatabaseName(), DB::getConfig('host'), DB::getConfig('port')]));
    }

    private function path(string $name): string
    {
        $root = realpath(storage_path('app/private'));
        if ($root === false || ! preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_-]{0,79}\.json\z/', $name)) {
            throw new InvalidArgumentException('Gunakan nama berkas JSON dalam storage/app/private.');
        }
        $path = $root.DIRECTORY_SEPARATOR.$name;
        CatalogImportPackage::assertPrivatePath($path);
        if (is_link($path) || (file_exists($path) && realpath($path) !== $path)) {
            throw new InvalidArgumentException('Berkas review harus berupa file privat biasa.');
        }

        return $path;
    }

    private function read(string $name): array
    {
        $path = $this->path($name);
        $contents = is_file($path) ? @file_get_contents($path, length: 2 * 1024 * 1024 + 1) : false;
        if (! is_string($contents) || strlen($contents) > 2 * 1024 * 1024) {
            throw new InvalidArgumentException('Berkas JSON tidak tersedia atau melebihi batas ukuran.');
        }
        try {
            $data = json_decode($contents, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InvalidArgumentException('Format JSON berkas review tidak valid.');
        }
        if (! is_array($data) || ($data !== [] && array_is_list($data))) {
            throw new InvalidArgumentException('Berkas review harus berupa objek JSON.');
        }

        return $data;
    }

    private function validEvidence(mixed $evidence): bool
    {
        return is_string($evidence) && trim($evidence) !== '' && mb_strlen($evidence) <= 1000;
    }

    private function signature(string $payload): string
    {
        try {
            $key = app('encrypter')->getKey();
        } catch (RuntimeException) {
            throw new DomainException('Kunci enkripsi CLI belum valid. Periksa environment dan config cache tanpa mengganti APP_KEY.');
        }

        return hash_hmac('sha256', "catalog-publication-v308a\n".$payload, $key);
    }
}
