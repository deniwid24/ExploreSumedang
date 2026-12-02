<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public const EMAIL_TAKEN = 'Alamat email ini sudah terdaftar.';

    protected $redirectRoute = 'register';

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['bail', 'required', 'string', 'email', 'max:255', Rule::unique('users')],
            'password' => self::passwordRules(),
        ];
    }

    /** @return list<string|Closure> */
    public static function passwordRules(): array
    {
        return [
            'bail', 'required', 'string', 'min:12', 'confirmed',
            function (string $attribute, string $value, Closure $fail): void {
                if (strlen($value) > 72 || str_contains($value, "\0")) {
                    $fail('Kata sandi maksimal 72 byte dan harus berisi karakter yang valid.');
                }
            },
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.*' => 'Masukkan nama dengan panjang maksimal 255 karakter.',
            'email.unique' => self::EMAIL_TAKEN,
            'email.*' => 'Masukkan alamat email yang valid.',
            'password.required' => 'Masukkan kata sandi.',
            'password.string' => 'Masukkan kata sandi yang valid.',
            'password.min' => 'Kata sandi harus memiliki minimal 12 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi harus sama.',
        ];
    }
}
