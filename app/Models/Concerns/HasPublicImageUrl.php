<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;

trait HasPublicImageUrl
{
    /** @return Attribute<string|null, never> */
    protected function publicUrl(): Attribute
    {
        return Attribute::make(get: function (): ?string {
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
