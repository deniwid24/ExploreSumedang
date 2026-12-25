<?php

namespace App\Http\Requests;

use App\Http\AdminCatalog;
use App\Http\PartnerWorkspace;
use Illuminate\Contracts\Validation\Validator;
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
            'category_id' => ['prohibited'],
            'category_display' => ['prohibited'],
            'description' => ['required', 'string', 'max:10000'],
            'address' => ['required', 'string', 'max:2000'],
            'district' => ['required', 'string', 'max:100'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90', 'decimal:0,7'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180', 'decimal:0,7'],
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

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $hours = $this->input('opening_hours');
            if (! is_array($hours)) {
                return;
            }
            foreach ($hours as $day => $schedule) {
                if ($schedule === null) {
                    continue;
                }
                if (! array_key_exists($day, AdminCatalog::DAYS) || ! is_array($schedule)) {
                    $validator->errors()->add('opening_hours', 'Hari atau format jadwal operasional tidak valid.');

                    continue;
                }
                if (isset($schedule['closed']) && filter_var($schedule['closed'], FILTER_VALIDATE_BOOLEAN)) {
                    continue;
                }
                $open = $schedule['open'] ?? null;
                $close = $schedule['close'] ?? null;
                if (! is_string($open) || ! preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/', $open)) {
                    $validator->errors()->add('opening_hours.'.$day.'.open', 'Isi jam buka dengan format HH:mm.');
                }
                if (! is_string($close) || ! preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/', $close)) {
                    $validator->errors()->add('opening_hours.'.$day.'.close', 'Isi jam tutup dengan format HH:mm.');
                } elseif (is_string($open) && preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/', $open) === 1
                    && $close <= $open) {
                    $validator->errors()->add('opening_hours.'.$day.'.close', 'Jam tutup harus setelah jam buka.');
                }
            }
        });
    }
}
