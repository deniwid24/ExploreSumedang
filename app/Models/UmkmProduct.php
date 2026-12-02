<?php

namespace App\Models;

use Database\Factories\UmkmProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name', 'description', 'price_rupiah', 'unit', 'kind', 'status', 'is_available'])]
class UmkmProduct extends Model
{
    /** @use HasFactory<UmkmProductFactory> */
    use HasFactory;

    public const KINDS = ['food' => 'Makanan', 'drink' => 'Minuman', 'other' => 'Lainnya'];

    public const STATUSES = ['draft' => 'Draf', 'published' => 'Terbit', 'archived' => 'Diarsipkan'];

    protected $attributes = ['kind' => 'other', 'status' => 'draft', 'is_available' => true];

    protected function casts(): array
    {
        return ['price_rupiah' => 'integer', 'is_available' => 'boolean'];
    }

    /** @return BelongsTo<Umkm, $this> */
    public function umkm(): BelongsTo
    {
        return $this->belongsTo(Umkm::class);
    }

    /** @param Builder<UmkmProduct> $query
     * @return Builder<UmkmProduct>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }
}
