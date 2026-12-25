<?php

namespace App\Http;

use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;

class PartnerRegistration
{
    public function isAvailable(): bool
    {
        if (config('partner-registration.enabled') !== true
            || $this->termsVersion() === null
            || $this->termsUrl() === null) {
            return false;
        }

        try {
            return $this->eligibleCategories()->exists();
        } catch (QueryException) {
            return false;
        }
    }

    public function termsVersion(): ?string
    {
        $version = config('partner-registration.terms_version');

        if (! is_string($version) || preg_match('/\A[^\x00-\x1F\x7F]{1,100}\z/', trim($version)) !== 1) {
            return null;
        }

        return trim($version);
    }

    public function termsUrl(): ?string
    {
        $url = config('partner-registration.terms_url');

        if (is_string($url) && trim($url) !== '') {
            $url = trim($url);
            if (filter_var($url, FILTER_VALIDATE_URL) === false || parse_url($url, PHP_URL_SCHEME) !== 'https'
                || parse_url($url, PHP_URL_USER) !== null || parse_url($url, PHP_URL_PASS) !== null) {
                return null;
            }

            return $url;
        }

        return app()->environment(['local', 'testing']) ? route('legal.partner-terms') : null;
    }

    /** @return Builder<Category> */
    public function eligibleCategories(): Builder
    {
        return Category::query()->where('is_active', true)
            ->where(function (Builder $categories): void {
                $categories->where(fn (Builder $umkm): Builder => $umkm->where('type', 'umkm')
                    ->whereIn('slug', config('partner-registration.category_slugs.umkm')))
                    ->orWhere(fn (Builder $destinations): Builder => $destinations->where('type', 'destination')
                        ->whereIn('slug', config('partner-registration.category_slugs.destination')));
            });
    }
}
