<?php

namespace App\Http\Requests;

use App\Http\AdminCatalog;
use App\Http\PartnerWorkspace;
use Illuminate\Foundation\Http\FormRequest;

class SavePartnerBusinessRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user('web');
        if ($user?->role !== 'mitra') {
            return false;
        }
        app(PartnerWorkspace::class)->business($user, $this->route('business'));

        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'category_id' => ['sometimes', 'required', 'integer', 'min:1'],
            'description' => ['required', 'string', 'max:10000'],
            'address' => ['required', 'string', 'max:2000'],
            'district' => ['required', 'string', 'max:100'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90', 'decimal:0,7'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180', 'decimal:0,7'],
            'opening_hours' => ['sometimes', 'array:'.implode(',', array_keys(AdminCatalog::DAYS))],
            'opening_hours.*' => ['nullable', 'string', 'max:120'],
            'contact_phone' => ['nullable', 'string', 'max:25', 'regex:/\A\+?[0-9][0-9 .()\-]{6,24}\z/'],
            'contact_email' => ['nullable', 'string', 'email', 'max:255'],
            'photo' => SaveCatalogRecordRequest::photoRules(),
            'photo_alt' => ['nullable', 'string', 'max:255'],
            'make_cover' => ['sometimes', 'boolean'],
            'owner_id' => ['prohibited'],
            'role' => ['prohibited'],
            'status' => ['prohibited'],
            'published_at' => ['prohibited'],
            'slug' => ['prohibited'],
            'path' => ['prohibited'],
            'disk' => ['prohibited'],
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('mitra.profile.edit', ['usaha' => $this->route('business')]);
    }
}
