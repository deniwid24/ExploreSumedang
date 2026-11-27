<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifyPartnerEmailRequest extends FormRequest
{
    protected $redirectRoute = 'partner-email-verification.show';

    public function authorize(): bool
    {
        return $this->user('web')->hasPendingPartnerApplication();
    }

    /** @return array<string, mixed> */
    public function validationData(): array
    {
        $body = $this->isJson() ? $this->json() : $this->request;

        return $body->all();
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['otp' => ['bail', 'required', 'string', 'regex:/\A[0-9]{6}\z/']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['otp.*' => 'Masukkan kode verifikasi enam digit.'];
    }
}
