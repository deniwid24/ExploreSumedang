<?php

namespace App\Models;

use App\Models\Concerns\HasPublicMapsUrl;
use Database\Factories\UmkmFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['category_id', 'name', 'slug', 'summary', 'description', 'address', 'district', 'latitude', 'longitude', 'contact_phone', 'contact_email', 'website_url', 'opening_hours'])]
class Umkm extends Model
{
    /** @use HasFactory<UmkmFactory> */
    use HasFactory, HasPublicMapsUrl, SoftDeletes;

    protected $table = 'umkms';

    protected $attributes = ['status' => 'draft'];

    /**
     * @param  Builder<Umkm>  $query
     * @return Builder<Umkm>
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        $query->where('status', 'published')
            ->whereBetween('published_at', ['1000-01-01 00:00:00', now()])
            ->whereRelation('category', 'is_active', true)
            ->whereRelation('category', 'type', 'umkm');

        if ($query->getModel()->getConnection()->getDriverName() === 'sqlite') {
            $query->whereRaw("datetime(published_at, '+0 seconds') = published_at");
        }

        return $query;
    }

    /** @return Attribute<bool, never> */
    protected function isDemo(): Attribute
    {
        return Attribute::make(get: fn (): bool => str_starts_with($this->slug, 'demo-umkm-'));
    }

    /** @return Attribute<string|null, never> */
    protected function whatsappUrl(): Attribute
    {
        return Attribute::make(get: function (): ?string {
            $phone = $this->public_phone;

            if ($phone === null) {
                return null;
            }

            $digits = preg_replace('/[ ().-]/', '', $phone);

            if (str_starts_with($digits, '08')) {
                $digits = '62'.substr($digits, 1);
            } elseif (str_starts_with($digits, '+')) {
                $digits = substr($digits, 1);
            }

            return preg_match('/\A628[1-9][0-9]{7,10}\z/', $digits) ? 'https://wa.me/'.$digits : null;
        });
    }

    /** @return Attribute<string|null, never> */
    protected function publicPhone(): Attribute
    {
        return Attribute::make(get: function (): ?string {
            $phone = trim((string) $this->contact_phone);
            $digits = preg_replace('/[^0-9]/', '', $phone);

            return preg_match('/\A\+?[0-9][0-9 ().-]*\z/', $phone)
                && strlen($digits) >= 7 && strlen($digits) <= 15 ? $phone : null;
        });
    }

    /** @return Attribute<string|null, never> */
    protected function publicWebsiteUrl(): Attribute
    {
        return Attribute::make(get: function (): ?string {
            $url = (string) $this->website_url;

            return filter_var($url, FILTER_VALIDATE_URL) && preg_match('#\Ahttps?://#i', $url) ? $url : null;
        });
    }

    /** @return Attribute<string|null, never> */
    protected function publicEmail(): Attribute
    {
        return Attribute::make(get: fn (): ?string => filter_var($this->contact_email, FILTER_VALIDATE_EMAIL) ?: null);
    }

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
        return $this->hasMany(UmkmImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<UmkmProduct, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(UmkmProduct::class);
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
