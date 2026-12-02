<?php

namespace App\Http\Requests;

use App\Http\PartnerRegistration;
use Closure;
use Illuminate\Validation\Rule;

class StorePartnerApplicationRequest extends RegisterRequest
{
    public const INVALID_CATEGORY = 'Pilih kategori usaha yang tersedia untuk pengajuan mitra.';

    protected $redirectRoute = 'partner-applications.create';

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $whatsapp = $this->input('owner_whatsapp');

        if (! is_string($whatsapp) || strlen($whatsapp) > 40 || preg_match('/\A\+?[0-9][0-9 ().-]*\z/', $whatsapp) !== 1) {
            return;
        }

        $number = str_replace([' ', '(', ')', '.', '-'], '', $whatsapp);
        $number = match (true) {
            str_starts_with($number, '08') => '+62'.substr($number, 1),
            str_starts_with($number, '628') => '+'.$number,
            str_starts_with($number, '8') => '+62'.$number,
            default => $number,
        };

        $this->merge(['owner_whatsapp' => $number]);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $registration = app(PartnerRegistration::class);
        $accountRules = $this->user('web') === null ? parent::rules() : [];

        return $accountRules + [
            'owner_whatsapp' => ['bail', 'required', 'string', 'regex:/\A\+[1-9][0-9]{7,14}\z/'],
            'business_name' => ['required', 'string', 'max:150'],
            'category_id' => [
                'bail', 'required', 'integer', 'min:1',
                function (string $attribute, mixed $value, Closure $fail) use ($registration): void {
                    if (! $registration->eligibleCategories()->whereKey($value)->exists()) {
                        $fail(self::INVALID_CATEGORY);
                    }
                },
            ],
            'business_address' => ['required', 'string', 'max:1000'],
            'terms_accepted' => ['accepted'],
            'terms_version' => ['bail', 'required', 'string', Rule::in([$registration->termsVersion()])],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return parent::messages() + [
            'owner_whatsapp.*' => 'Masukkan nomor WhatsApp yang valid dengan awalan 08 atau kode negara.',
            'business_name.*' => 'Masukkan nama usaha dengan panjang maksimal 150 karakter.',
            'category_id.*' => self::INVALID_CATEGORY,
            'business_address.*' => 'Masukkan alamat usaha dengan panjang maksimal 1000 karakter.',
            'terms_accepted.accepted' => 'Setujui syarat dan ketentuan untuk mengirim pengajuan.',
            'terms_version.*' => 'Muat ulang formulir dan tinjau kembali syarat dan ketentuan.',
        ];
    }
}
