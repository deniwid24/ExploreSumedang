<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAdminProfileRequest extends FormRequest
{
    protected $redirectRoute = 'admin.settings.edit';

    public function authorize(): bool
    {
        return $this->user('web')?->role === 'admin';
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['prohibited'],
            'role' => ['prohibited'],
            'user_id' => ['prohibited'],
            'email_verified_at' => ['prohibited'],
        ];
    }
}
