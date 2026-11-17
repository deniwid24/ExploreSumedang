<?php

namespace App\Models;

use Database\Factories\UmkmFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['category_id', 'name', 'slug', 'summary', 'description', 'address', 'district', 'latitude', 'longitude', 'contact_phone', 'website_url', 'opening_hours'])]
class Umkm extends Model
{
    /** @use HasFactory<UmkmFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'umkms';

    protected $attributes = ['status' => 'draft'];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'opening_hours' => 'array',
            'published_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** @return HasMany<UmkmImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(UmkmImage::class)->orderBy('sort_order');
    }
}
