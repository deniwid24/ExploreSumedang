<?php

namespace App\Models;

use Database\Factories\UmkmProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name', 'description', 'price_rupiah', 'unit', 'kind', 'status', 'is_available'])]
class UmkmProduct extends Model
{
    /** @use HasFactory<UmkmProductFactory> */
    use HasFactory;
    use SoftDeletes;

    public const KINDS = ['food' => 'Makanan', 'drink' => 'Minuman', 'other' => 'Lainnya'];

    public const PRICE_BANDS = [
        'under-10000' => ['min' => null, 'max' => 9999, 'label' => 'Di bawah Rp10.000'],
        '10000-25000' => ['min' => 10000, 'max' => 25000, 'label' => 'Rp10.000–Rp25.000'],
        '25000-50000' => ['min' => 25001, 'max' => 50000, 'label' => 'Rp25.000–Rp50.000'],
        'above-50000' => ['min' => 50001, 'max' => null, 'label' => 'Di atas Rp50.000'],
    ];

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
