<?php

namespace App\Http;

use App\Models\Destination;
use App\Models\DestinationImage;
use App\Models\Umkm;
use App\Models\UmkmImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use League\Flysystem\UnableToReadFile;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final class AdminCatalogImages
{
    public function store(UploadedFile $photo): string
    {
        $extension = match ($photo->getMimeType()) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => throw ValidationException::withMessages(['photo' => 'Format foto tidak didukung.']),
        };

        $name = Str::uuid().'.'.$extension;
        $path = $photo->storeAs('catalog-uploads', $name, 'local');

        if ($path === false) {
            $this->deleteFile('catalog-uploads/'.$name);
            abort(503, 'Foto belum dapat disimpan.');
        }

        return $path;
    }

    public function attach(Destination|Umkm $record, string $path, ?string $alt, ?string $caption = null): void
    {
        $images = $record->images();
        $position = ($images->max('sort_order') ?? -1) + 1;
        if ($images->count() >= 12 || $position > 65535) {
            throw ValidationException::withMessages(['photo' => 'Hapus foto sebelum menambah foto baru. Galeri menampung maksimal 12 foto.']);
        }

        $image = $images->create(['disk' => 'local', 'path' => $path, 'alt_text' => $alt, 'caption' => $caption, 'sort_order' => $position]);
        abort_unless($image->exists, 503);
    }

    public function deleteFile(string $path): void
    {
        try {
            if (Storage::disk('local')->delete($path)) {
                return;
            }
        } catch (Throwable) {
        }

        Log::warning('Berkas katalog belum dapat dibersihkan.');
    }

    public function response(DestinationImage|UmkmImage $image): StreamedResponse
    {
        abort_unless($image->isManagedUpload(), 404);

        return $this->responsePath($image->path);
    }

    public static function isManagedPath(?string $path): bool
    {
        return preg_match('#\Acatalog-uploads/[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\.(?:jpg|png|webp)\z#', $path ?? '') === 1;
    }

    public function responsePath(?string $path): StreamedResponse
    {
        abort_unless(self::isManagedPath($path), 404);

        $type = match (pathinfo($path, PATHINFO_EXTENSION)) {
            'jpg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
        };

        try {
            $stream = Storage::disk('local')->readStream($path);
        } catch (UnableToReadFile) {
            abort(404);
        }
        abort_unless(is_resource($stream), 404);

        return response()->stream(static function () use ($stream): void {
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, headers: ['Content-Type' => $type, 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
