<?php

namespace App\Http;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class PartnerProfilePhotos
{
    public function store(UploadedFile $photo, int $userId): string
    {
        $rules = ['image' => 'jpg,jpeg,png,webp', 'max' => 2048];
        $mime = $photo->getMimeType();
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw ValidationException::withMessages(['photo' => 'Format foto harus JPG, JPEG, PNG, atau WebP.']);
        }
        if ($photo->getSize() === false || $photo->getSize() > $rules['max'] * 1024) {
            throw ValidationException::withMessages(['photo' => 'Ukuran foto maksimal 2 MB.']);
        }

        $extension = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        };
        $path = $photo->storeAs('partner-profile-photos', (string) $userId.'-'.Str::uuid().'.'.$extension, 'local');
        abort_if($path === false, 503, 'Foto profil belum dapat disimpan.');

        return $path;
    }

    public function deleteOwned(?string $path, int $userId): void
    {
        if (is_string($path) && preg_match('~\Apartner-profile-photos/'.preg_quote((string) $userId, '~').'-[0-9a-f-]+\.(?:jpg|png|webp)\z~', $path) === 1) {
            Storage::disk('local')->delete($path);
        }
    }

    public function response(string $path): StreamedResponse
    {
        abort_unless(preg_match('~\Apartner-profile-photos/\d+-[0-9a-f-]+\.(?:jpg|png|webp)\z~', $path) === 1, 404);
        abort_unless(Storage::disk('local')->exists($path), 404);
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $mime = match ($extension) {
            'jpg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
        };
        $stream = Storage::disk('local')->readStream($path);
        abort_unless(is_resource($stream), 404);

        return response()->stream(static function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        }, 200, ['Content-Type' => $mime, 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
