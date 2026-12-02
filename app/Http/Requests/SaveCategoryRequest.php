<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web')?->role === 'admin';
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $slug = Rule::unique('categories', 'slug');
        if ($this->route('category') !== null) {
            $slug->ignore($this->route('category'));
        }

        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:150', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slug],
            'type' => ['required', Rule::in(['destination', 'umkm'])],
            'description' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['required', 'integer', 'between:0,65535'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['slug.unique' => 'Slug kategori sudah digunakan.'];
    }
}
