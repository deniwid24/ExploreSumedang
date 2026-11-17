<?php

namespace App\Models;

use Database\Factories\UmkmFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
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
            $phone = trim((string) $this->contact_phone);

            if (! preg_match('/\A\+?[0-9][0-9 ().-]*\z/', $phone)) {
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
    protected function mapsUrl(): Attribute
    {
        return Attribute::make(get: function (): ?string {
            $latitude = $this->getRawOriginal('latitude');
            $longitude = $this->getRawOriginal('longitude');

            if (! is_numeric($latitude) || ! is_numeric($longitude)
                || abs((float) $latitude) > 90 || abs((float) $longitude) > 180) {
                return null;
            }

            return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($this->latitude.','.$this->longitude);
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
