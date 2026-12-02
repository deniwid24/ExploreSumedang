<?php

namespace App\Http\Requests;

use App\Http\PartnerWorkspace;
use App\Models\UmkmProduct;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePartnerProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user('web');
        if ($user?->role !== 'mitra') {
            return false;
        }
        $business = app(PartnerWorkspace::class)->business($user, $this->route('business'));
        if ($this->route('product') !== null) {
            $business->products()->findOrFail($this->route('product'));
        }

        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price_rupiah' => ['required', 'integer', 'between:0,4294967295'],
            'unit' => ['required', 'string', 'max:40'],
            'kind' => ['required', Rule::in(array_keys(UmkmProduct::KINDS))],
            'status' => ['required', Rule::in(array_keys(UmkmProduct::STATUSES))],
            'is_available' => ['required', 'boolean'],
            'photo' => SaveCatalogRecordRequest::photoRules(),
            'umkm_id' => ['prohibited'],
            'owner_id' => ['prohibited'],
            'role' => ['prohibited'],
            'published_at' => ['prohibited'],
            'photo_path' => ['prohibited'],
            'disk' => ['prohibited'],
            'path' => ['prohibited'],
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->route('product') === null
            ? route('mitra.products.create', $this->route('business'))
            : route('mitra.products.edit', [$this->route('business'), $this->route('product')]);
    }
}
