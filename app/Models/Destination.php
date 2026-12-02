<?php

namespace App\Models;

use App\Models\Concerns\HasPublicMapsUrl;
use Database\Factories\DestinationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['category_id', 'name', 'slug', 'summary', 'description', 'address', 'district', 'latitude', 'longitude', 'ticket_price', 'opening_hours'])]
class Destination extends Model
{
    /** @use HasFactory<DestinationFactory> */
    use HasFactory, HasPublicMapsUrl, SoftDeletes;

    protected $attributes = ['status' => 'draft'];

    /** @param Builder<Destination> $query
     * @return Builder<Destination>
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->whereHas('category', function (Builder $category): void {
                $category->where('is_active', true)->where('type', 'destination');
            });
    }

    /** @return Attribute<bool, never> */
    protected function isDemo(): Attribute
    {
        return Attribute::make(get: fn (): bool => str_starts_with((string) $this->slug, 'demo-'));
    }

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'ticket_price' => 'decimal:2',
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
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<DestinationImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(DestinationImage::class)->orderBy('sort_order');
    }

    /** @return HasMany<VisitorReview, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(VisitorReview::class);
    }

    /** @return HasMany<VisitorReview, $this> */
    public function approvedReviews(): HasMany
    {
        return $this->reviews()->approved();
    }
}
