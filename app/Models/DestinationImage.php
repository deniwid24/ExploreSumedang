<?php

namespace App\Models;

use Database\Factories\DestinationImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['disk', 'path', 'alt_text', 'caption', 'sort_order'])]
class DestinationImage extends Model
{
    /** @use HasFactory<DestinationImageFactory> */
    use HasFactory;

    protected $attributes = ['disk' => 'public', 'sort_order' => 0];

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

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    /** @return BelongsTo<Destination, $this> */
    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }
}
