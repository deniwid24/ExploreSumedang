<?php

namespace App\Models\Concerns;

use App\Http\AdminCatalogImages;
use App\Models\DestinationImage;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;

trait HasPublicImageUrl
{
    public function isManagedUpload(): bool
    {
        return $this->disk === 'local' && AdminCatalogImages::isManagedPath($this->path);
    }

    /** @return Attribute<string|null, never> */
    protected function publicUrl(): Attribute
    {
        return Attribute::make(get: function (): ?string {
            if ($this->isManagedUpload()) {
                return route('catalog-image.show', [
                    'collection' => $this instanceof DestinationImage ? 'wisata' : 'umkm',
                    'image' => $this->getKey(),
                ]);
            }

            $path = (string) $this->path;

            if ($this->disk !== 'public'
                || ! preg_match('#^(?:[a-z0-9_-]+/)*[a-z0-9][a-z0-9._-]*\.(?:jpe?g|png|webp|gif|avif)$#i', $path)) {
                return null;
            }

            $url = Storage::disk('public')->url($path);

            return ! str_starts_with($url, '//') && preg_match('#^(?:https?://|/)#i', $url) ? $url : null;
        });
    }
}
