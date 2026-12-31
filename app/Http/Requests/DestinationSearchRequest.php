<?php

namespace App\Http\Requests;

use App\Http\TourismListing;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DestinationSearchRequest extends FormRequest
{
    protected $redirectRoute = 'wisata.index';

    protected string $categoryType = 'destination';

    protected string $categoryLabel = 'wisata';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $values = [];

        foreach (['q', 'category', 'district', 'ticket'] as $field) {
            if (is_string($this->input($field))) {
                $values[$field] = trim($this->input($field));
            }
        }

        $this->merge($values);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => [
                'nullable', 'string', 'max:150', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::exists('categories', 'slug')->where('type', $this->input('category') === TourismListing::SLUG ? 'umkm' : $this->categoryType)->where('is_active', true),
            ],
            'district' => ['nullable', 'string', 'max:100'],
            'ticket' => ['nullable', 'string', Rule::in(['free', 'paid'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ];
    }

    /** @return array{q: string, category: string, district?: string, ticket?: string} */
    public function filters(): array
    {
        $values = $this->validated();
        $filters = ['q' => $values['q'] ?? '', 'category' => $values['category'] ?? ''];

        foreach (['district', 'ticket'] as $field) {
            if (($values[$field] ?? '') !== '') {
                $filters[$field] = $values[$field];
            }
        }

        return $filters;
    }

    public function messages(): array
    {
        return [
            'q.string' => 'Kata pencarian harus berupa teks.',
            'q.max' => 'Kata pencarian maksimal 100 karakter.',
            'category.exists' => "Pilih kategori {$this->categoryLabel} aktif yang tersedia.",
            'category.regex' => "Format kategori {$this->categoryLabel} tidak valid.",
            'district.string' => 'Pilih lokasi yang valid.',
            'district.max' => 'Nama kecamatan terlalu panjang.',
            'ticket.in' => 'Pilih kondisi harga tiket yang tersedia.',
            'page.integer' => 'Nomor halaman harus berupa angka.',
            'page.min' => 'Nomor halaman minimal 1.',
            'page.max' => 'Nomor halaman terlalu besar.',
        ];
    }
}
