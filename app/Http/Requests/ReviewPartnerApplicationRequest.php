<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReviewPartnerApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web')?->role === 'admin';
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $rules = [
            'reason' => ['required', 'string', 'max:800'],
            'role' => ['prohibited'],
            'status' => ['prohibited'],
            'owner_id' => ['prohibited'],
            'user_id' => ['prohibited'],
            'approved_umkm_id' => ['prohibited'],
            'published_at' => ['prohibited'],
        ];

        return $this->route('decision') === 'approve' ? $rules + [
            'district' => ['required', 'string', 'max:100'],
            'public_address' => ['required', 'string', 'max:2000'],
        ] : $rules;
    }

    protected function getRedirectUrl(): string
    {
        return route('admin.partners.show', $this->route('application'));
    }
}
