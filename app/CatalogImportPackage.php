<?php

namespace App;

use InvalidArgumentException;
use JsonException;
use RuntimeException;

final readonly class CatalogImportPackage
{
    private const MAX_IMAGE_BYTES = 4 * 1024 * 1024;

    private const IMAGE_PATH = '#\Aimages/(?:[a-z0-9][a-z0-9._-]{0,63}/){0,3}[a-z0-9][a-z0-9._-]{0,63}\.(?:jpe?g|png|webp)\z#i';

    /**
     * @param  list<mixed>  $records
     * @param  array<string, array{path?: string, hash?: string, approved?: bool, problem?: string}>  $images
     */
    private function __construct(public string $checksum, public array $records, public array $images) {}

    public static function open(string $folder): self
    {
        $root = self::root($folder);

        return self::load($root);
    }

    /** @return array{contents: string, mime: string} */
    public static function preview(string $folder, string $relative, string $checksum): array
    {
        if (! self::isImagePath($relative)) {
            throw new InvalidArgumentException('Path foto tidak valid.');
        }
        $contents = self::read(self::root($folder), $relative, self::MAX_IMAGE_BYTES);
        if (! hash_equals($checksum, hash('sha256', $contents))) {
            throw new InvalidArgumentException('Foto tidak cocok dengan checksum review.');
        }

        return ['contents' => $contents, 'mime' => self::imageMime($relative)];
    }

    private static function root(string $folder): string
    {
        if (! preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_-]{0,79}\z/', $folder)) {
            throw new InvalidArgumentException('Nama folder paket harus berupa satu nama di disk privat.');
        }

        $private = realpath(storage_path('app/private'));
        if ($private === false) {
            throw new InvalidArgumentException('Direktori paket privat tidak tersedia.');
        }
        $root = $private.DIRECTORY_SEPARATOR.$folder;
        if (! is_dir($root) || is_link($root) || realpath($root) !== $root) {
            throw new InvalidArgumentException('Folder paket tidak ditemukan atau bukan direktori privat biasa.');
        }
        self::assertPrivatePath($root);

        return $root;
    }

    public static function assertPrivatePath(string $privatePath): void
    {
        foreach ([public_path(), public_path('storage'), storage_path('app/public'), config('filesystems.disks.public.root')] as $path) {
            $publicRoot = is_string($path) ? realpath($path) : false;
            if ($publicRoot !== false && (self::inside($privatePath, $publicRoot) || self::inside($publicRoot, $privatePath))) {
                throw new InvalidArgumentException('Folder foto terhubung ke penyimpanan publik.');
            }
        }
    }

    private static function load(string $root): self
    {
        $manifest = self::read($root, 'manifest.sha256', 256 * 1024);
        $manifestEntries = preg_split('/\r?\n/', rtrim($manifest, "\r\n"));
        if (count($manifestEntries) > 1002) {
            throw new InvalidArgumentException('Manifest melebihi batas jumlah berkas.');
        }

        $files = [];
        foreach ($manifestEntries as $entry) {
            if (! preg_match('/\A([a-f0-9]{64}) [ *](.+)\z/i', $entry, $parts)) {
                throw new InvalidArgumentException('Format manifest SHA-256 tidak valid.');
            }
            [, $hash, $relative] = $parts;
            $key = strtolower($relative);
            if (isset($files[$key]) || (! in_array($relative, ['catalog.json', 'README.txt'], true) && ! self::isImagePath($relative))) {
                throw new InvalidArgumentException('Manifest mengandung path ganda atau terlarang.');
            }

            $limit = match ($relative) {
                'catalog.json' => 2 * 1024 * 1024,
                'README.txt' => 128 * 1024,
                default => self::MAX_IMAGE_BYTES,
            };
            $file = self::file($root, $relative, $limit);
            if (@hash_file('sha256', $file) !== strtolower($hash)) {
                throw new InvalidArgumentException('Checksum berkas paket tidak cocok dengan manifest.');
            }
            $files[$key] = ['relative' => $relative, 'path' => $file, 'hash' => strtolower($hash)];
        }
        if (! isset($files['catalog.json'])) {
            throw new InvalidArgumentException('Manifest tidak memuat catalog.json.');
        }

        $json = self::read($root, 'catalog.json', 2 * 1024 * 1024);
        if (hash('sha256', $json) !== $files['catalog.json']['hash']) {
            throw new InvalidArgumentException('catalog.json berubah selama validasi.');
        }

        try {
            $data = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InvalidArgumentException('catalog.json bukan JSON yang valid.');
        }
        if (($data['format_version'] ?? null) !== 1 || ! self::isList($data['records'] ?? null, 250) || ! self::isList($data['assets'] ?? null, 1000)) {
            throw new InvalidArgumentException('Paket wajib memiliki format_version 1 serta daftar records dan assets yang valid.');
        }

        $images = [];
        $mime = new \finfo(FILEINFO_MIME_TYPE);
        foreach ($data['assets'] as $index => $asset) {
            $relative = $asset['path'] ?? null;
            if (! self::isImagePath($relative)) {
                $images['asset-'.($index + 1)] = ['problem' => 'path_aset_terlarang'];

                continue;
            }
            if (isset($images[$relative])) {
                $images[$relative] = ['problem' => 'metadata_aset_ganda'];

                continue;
            }
            $images[$relative] = self::inspectImage($asset, $files[strtolower($relative)] ?? [], $mime);
        }

        return new self(hash('sha256', $manifest), $data['records'], $images);
    }

    public static function isImagePath(mixed $path): bool
    {
        return is_string($path) && strlen($path) <= 255 && preg_match(self::IMAGE_PATH, $path) === 1;
    }

    public static function isList(mixed $list, int $limit): bool
    {
        return is_array($list) && array_is_list($list) && count($list) <= $limit;
    }

    /** @param  array<string, mixed>  $asset
     * @param  array<string, string>  $manifest
     * @return array{path?: string, hash?: string, approved?: bool, problem?: string}
     */
    private static function inspectImage(array $asset, array $manifest, \finfo $mime): array
    {
        $relative = $asset['path'];
        if (($manifest['relative'] ?? null) !== $relative || ($asset['sha256'] ?? null) !== $manifest['hash']) {
            return ['problem' => 'checksum_aset_tidak_cocok'];
        }

        $path = $manifest['path'];
        $dimensions = @getimagesize($path);
        $expected = self::imageMime($relative);
        if (! $dimensions || @$mime->file($path) !== $expected || $dimensions['mime'] !== $expected
            || min($dimensions[0], $dimensions[1]) < 1 || max($dimensions[0], $dimensions[1]) > 6000
            || ($asset['width'] ?? null) !== $dimensions[0] || ($asset['height'] ?? null) !== $dimensions[1]
            || ($asset['bytes'] ?? null) !== @filesize($path)) {
            return ['problem' => 'mime_dimensi_atau_ukuran_tidak_valid'];
        }

        return ['path' => $path, 'hash' => $manifest['hash'], 'approved' => ($asset['rights_status'] ?? null) === 'approved'];
    }

    private static function imageMime(string $relative): string
    {
        return match (strtolower(pathinfo($relative, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
        };
    }

    /** @param  array{path: string, hash: string, approved: bool}  $image */
    public static function assertUnchangedImage(array $image): void
    {
        clearstatcache(true, $image['path']);
        if (realpath($image['path']) !== $image['path'] || is_link($image['path']) || ! is_file($image['path'])
            || @filesize($image['path']) > self::MAX_IMAGE_BYTES || @hash_file('sha256', $image['path']) !== $image['hash']) {
            throw new RuntimeException('Foto yang disetujui berubah selama import.');
        }
    }

    private static function read(string $root, string $relative, int $limit): string
    {
        $contents = @file_get_contents(self::file($root, $relative, $limit), length: $limit + 1);
        if (! is_string($contents) || strlen($contents) > $limit) {
            throw new InvalidArgumentException('Berkas paket tidak dapat dibaca dalam batas ukuran.');
        }

        return $contents;
    }

    private static function file(string $root, string $relative, int $limit): string
    {
        $path = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative);
        $bytes = @filesize($path);
        if (is_link($path) || realpath($path) !== $path || ! is_file($path) || ! is_int($bytes) || $bytes < 1 || $bytes > $limit) {
            throw new InvalidArgumentException('Berkas manifest hilang, berada di luar paket, atau melebihi batas ukuran.');
        }

        return $path;
    }

    private static function inside(string $path, string $root): bool
    {
        return $path === $root || str_starts_with($path, rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR);
    }
}
