<?php

namespace App\Http\Requests;

class UmkmSearchRequest extends DestinationSearchRequest
{
    public const CRAFT_CATEGORY_SLUG = 'kerajinan';

    protected $redirectRoute = 'umkm.index';

    protected string $categoryType = 'umkm';

    protected string $categoryLabel = 'UMKM';

    public function rules(): array
    {
        $rules = parent::rules();

        if ($this->input('category') === self::CRAFT_CATEGORY_SLUG) {
            $rules['category'] = ['required', 'string'];
        }

        return $rules;
    }

    protected function getRedirectUrl(): string
    {
        if ($this->input('category') === self::CRAFT_CATEGORY_SLUG) {
            return route('umkm.index', ['category' => self::CRAFT_CATEGORY_SLUG]);
        }

        return parent::getRedirectUrl();
    }
}
