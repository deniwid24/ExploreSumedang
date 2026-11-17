<?php

namespace App\Models;

use App\Models\Concerns\HasPublicImageUrl;
use Database\Factories\UmkmImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['disk', 'path', 'alt_text', 'caption', 'sort_order'])]
class UmkmImage extends Model
{
    /** @use HasFactory<UmkmImageFactory> */
    use HasFactory, HasPublicImageUrl;

    protected $attributes = ['disk' => 'public', 'sort_order' => 0];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    /** @return BelongsTo<Umkm, $this> */
    public function umkm(): BelongsTo
    {
        return $this->belongsTo(Umkm::class);
    }
}
