<?php

namespace App\Http\Requests;

use App\Http\AdminCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCatalogRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web')?->role === 'admin';
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $catalog = AdminCatalog::forRequest($this);
        $category = Rule::exists('categories', 'id')->where('type', $catalog->destination ? 'destination' : 'umkm');
        if ($catalog->variant !== null) {
            $category->where('slug', $catalog->variant);
        }

        $slug = Rule::unique($catalog->makeRecord()->getTable(), 'slug');
        if ($this->route('record') !== null) {
            $slug->ignore($this->route('record'));
        }

        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:180', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slug],
            'category_id' => ['required', 'integer', 'min:1', $category],
            'summary' => ['nullable', 'string', 'max:300'],
            'description' => ['required', 'string', 'max:10000'],
            'address' => ['required', 'string', 'max:2000'],
            'district' => ['required', 'string', 'max:100'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90', 'decimal:0,7'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180', 'decimal:0,7'],
            'opening_hours' => ['sometimes', 'array:'.implode(',', array_keys(AdminCatalog::DAYS))],
            'opening_hours.*' => ['nullable', 'string', 'max:120'],
            'status' => ['required', Rule::in(array_keys(AdminCatalog::STATUSES))],
            'photo' => self::photoRules(),
            'photo_alt' => ['nullable', 'string', 'max:255'],
            'owner_id' => ['prohibited'],
            'created_by' => ['prohibited'],
            'published_at' => ['prohibited'],
            'disk' => ['prohibited'],
            'path' => ['prohibited'],
        ];

        return $rules + ($catalog->destination
            ? ['ticket_price' => ['nullable', 'numeric', 'between:0,9999999999.99', 'decimal:0,2']]
            : [
                'contact_phone' => ['nullable', 'string', 'max:25', 'regex:/\A\+?[0-9][0-9 .()\-]{6,24}\z/'],
                'website_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            ]);
    }

    /** @return list<string> */
    public static function photoRules(): array
    {
        return ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:min_width=1,min_height=1,max_width=6000,max_height=6000'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'category_id.exists' => 'Pilih kategori yang sesuai dengan jenis data ini.',
            'slug.unique' => 'Slug sudah digunakan, termasuk oleh data yang telah dihapus.',
            'photo.image' => 'Unggah foto JPG, PNG, atau WebP.',
            'photo.mimes' => 'Unggah foto JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto maksimal 4 MB.',
            'photo.dimensions' => 'Lebar dan tinggi foto maksimal 6000 piksel.',
        ];
    }
}
