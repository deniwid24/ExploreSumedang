<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAdminPasswordRequest extends FormRequest
{
    protected $redirectRoute = 'admin.settings.edit';

    public function authorize(): bool
    {
        return $this->user('web')?->role === 'admin';
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'max:1024'],
            'password' => [...RegisterRequest::passwordRules(), 'different:current_password'],
            'role' => ['prohibited'],
            'user_id' => ['prohibited'],
        ];
    }
}
