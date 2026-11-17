<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MahasiswaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $mahasiswa = $this->route('mahasiswa');

        return [
            'nim' => ['required', 'regex:/^[0-9]{5,20}$/', Rule::unique('mahasiswa', 'nim')->ignore($mahasiswa)],
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('mahasiswa', 'email')->ignore($mahasiswa)],
            'program_studi' => ['required', 'string', 'max:100'],
            'angkatan' => ['required', 'integer', 'between:1990,'.now()->year],
            'status' => ['required', Rule::in(['Aktif', 'Cuti', 'Lulus', 'Nonaktif'])],
            'telepon' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+().\s-]+$/'],
            'alamat' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'unique' => ':attribute sudah digunakan mahasiswa lain.',
            'max' => ':attribute terlalu panjang (maksimal :max karakter).',
            'nim.regex' => 'NIM harus terdiri dari 5–20 angka.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'angkatan.integer' => 'Angkatan harus berupa tahun.',
            'angkatan.between' => 'Angkatan harus antara 1990 dan '.now()->year.'.',
            'status.in' => 'Pilih status mahasiswa yang tersedia.',
            'telepon.regex' => 'Format nomor telepon tidak valid.',
        ];
    }

    public function attributes(): array
    {
        return ['nim' => 'NIM', 'nama' => 'Nama lengkap', 'email' => 'Email', 'program_studi' => 'Program studi', 'angkatan' => 'Angkatan', 'status' => 'Status', 'telepon' => 'Telepon', 'alamat' => 'Alamat'];
    }
}
