<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePartnerPasswordRequest extends FormRequest
{
    protected $redirectRoute = 'mitra.settings.edit';

    public function authorize(): bool
    {
        return $this->user('web')?->role === 'mitra';
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'max:1024'],
            'password' => [...RegisterRequest::passwordRules(), 'different:current_password'],
            'role' => ['prohibited'],
            'user_id' => ['prohibited'],
            'email' => ['prohibited'],
        ];
    }
}
