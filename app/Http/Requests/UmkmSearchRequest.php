<?php

namespace App\Http\Requests;

use App\Models\UmkmProduct;
use Illuminate\Validation\Rule;

class UmkmSearchRequest extends DestinationSearchRequest
{
    public const CRAFT_CATEGORY_SLUG = 'kerajinan';

    protected $redirectRoute = 'umkm.index';

    protected string $categoryType = 'umkm';

    protected string $categoryLabel = 'UMKM';

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $values = [];

        foreach (['product_kind', 'product', 'price_band', 'price_min', 'price_max'] as $field) {
            if (is_string($this->input($field))) {
                $values[$field] = trim($this->input($field));
            }
        }

        $this->merge($values);
    }

    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['ticket']);

        if ($this->input('category') === self::CRAFT_CATEGORY_SLUG) {
            $rules['category'] = ['required', 'string'];
        }

        $rules['product_kind'] = ['nullable', 'string', Rule::in(array_keys(UmkmProduct::KINDS))];
        $rules['product'] = ['nullable', 'string', 'max:150'];
        $rules['price_band'] = ['nullable', 'string', Rule::in(array_keys(UmkmProduct::PRICE_BANDS))];
        $rules['price_min'] = ['nullable', 'integer', 'min:0', 'max:4294967295'];
        $rules['price_max'] = ['nullable', 'integer', 'min:0', 'max:4294967295'];

        if ($this->filled('price_min')) {
            $rules['price_max'][] = 'gte:price_min';
        }

        return $rules;
    }

    /** @return array{q: string, category: string, district?: string, product_kind?: string, product?: string, price_band?: string, price_min?: string, price_max?: string} */
    public function filters(): array
    {
        $filters = parent::filters();
        $values = $this->validated();

        foreach (['product_kind', 'product', 'price_band', 'price_min', 'price_max'] as $field) {
            if (($values[$field] ?? '') !== '') {
                $filters[$field] = (string) $values[$field];
            }
        }

        return $filters;
    }

    public function messages(): array
    {
        return parent::messages() + [
            'product_kind.in' => 'Pilih jenis produk yang tersedia.',
            'product.max' => 'Nama produk maksimal 150 karakter.',
            'price_band.in' => 'Pilih rentang harga yang tersedia.',
            'price_min.integer' => 'Harga minimum harus berupa angka.',
            'price_min.min' => 'Harga minimum tidak boleh kurang dari nol.',
            'price_min.max' => 'Harga minimum terlalu besar.',
            'price_max.integer' => 'Harga maksimum harus berupa angka.',
            'price_max.min' => 'Harga maksimum tidak boleh kurang dari nol.',
            'price_max.max' => 'Harga maksimum terlalu besar.',
            'price_max.gte' => 'Harga maksimum harus sama dengan atau lebih besar dari harga minimum.',
        ];
    }

    protected function getRedirectUrl(): string
    {
        if ($this->input('category') === self::CRAFT_CATEGORY_SLUG) {
            return route('umkm.index', ['category' => self::CRAFT_CATEGORY_SLUG]);
        }

        return parent::getRedirectUrl();
    }
}
