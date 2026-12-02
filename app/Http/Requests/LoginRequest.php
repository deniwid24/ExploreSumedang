<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class LoginRequest extends FormRequest
{
    public function portal(): string
    {
        return $this->routeIs('admin.login.store') ? 'admin.login' : 'login';
    }

    protected function getRedirectUrl(): string
    {
        return route($this->portal());
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:1024'],
            'remember' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'email.*' => 'Masukkan alamat email yang valid.',
            'password.*' => 'Masukkan kata sandi yang valid.',
            'remember.boolean' => 'Pilihan tetap masuk tidak valid.',
        ];
    }
}
