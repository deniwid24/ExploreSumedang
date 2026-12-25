<?php

namespace App\Http\Requests;

use App\Models\VisitorComplaint;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class StoreVisitorComplaintRequest extends FormRequest
{
    protected $errorBag = 'visitorComplaint';

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:120'],
            'contact' => ['required', 'string', 'max:254'],
            'category' => ['required', 'string', 'in:'.implode(',', array_keys(VisitorComplaint::CATEGORIES))],
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
            'id' => ['prohibited'],
            'status' => ['prohibited'],
            'created_at' => ['prohibited'],
            'updated_at' => ['prohibited'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $contact = $this->input('contact');
            if (! is_string($contact) || trim($contact) === '' || filter_var($contact, FILTER_VALIDATE_EMAIL)
                || preg_match('/\A\+?\d(?:[ .()\-]*\d){8,}\z/u', $contact) === 1) {
                return;
            }

            $validator->errors()->add('contact', 'Masukkan alamat email atau nomor WhatsApp yang valid.');
        });
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'full_name.max' => 'Nama lengkap maksimal 120 karakter.',
            'contact.required' => 'Email atau nomor WhatsApp wajib diisi.',
            'contact.max' => 'Email atau nomor WhatsApp terlalu panjang.',
            'category.required' => 'Pilih kategori pengaduan.',
            'category.in' => 'Pilih kategori pengaduan yang tersedia.',
            'subject.required' => 'Subjek pengaduan wajib diisi.',
            'subject.max' => 'Subjek pengaduan maksimal 160 karakter.',
            'message.required' => 'Isi pengaduan wajib diisi.',
            'message.min' => 'Isi pengaduan minimal 10 karakter.',
            'message.max' => 'Isi pengaduan maksimal 3.000 karakter.',
        ];
    }
}
