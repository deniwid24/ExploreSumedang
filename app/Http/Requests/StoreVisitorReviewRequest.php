<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreVisitorReviewRequest extends FormRequest
{
    protected $errorBag = 'visitorReview';

    private const CONTACT_PATTERN = '/(?:[^\s@]+@[^\s@]+\.[\pL]{2,}|(?<!\d)\+?\d(?:[ .()\-]*\d){8,}(?!\d))/u';

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'regex:/\A[1-5]\z/'],
            'display_name' => ['bail', 'nullable', 'string', 'max:60', 'not_regex:'.self::CONTACT_PATTERN],
            'body' => ['bail', 'nullable', 'string', 'max:2000', 'not_regex:'.self::CONTACT_PATTERN],
            'website' => ['prohibited'],
            'status' => ['missing'],
            'reviewed_by' => ['missing'],
            'reviewed_at' => ['missing'],
            'decision_reason' => ['missing'],
            'destination_id' => ['missing'],
            'umkm_id' => ['missing'],
            'user_id' => ['missing'],
            'owner_id' => ['missing'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'rating.required' => 'Pilih rating dari 1 sampai 5 bintang.',
            'rating.integer' => 'Pilih rating dari 1 sampai 5 bintang.',
            'rating.regex' => 'Pilih rating dari 1 sampai 5 bintang.',
            'display_name.not_regex' => 'Gunakan nama samaran tanpa email atau nomor telepon.',
            'body.not_regex' => 'Hapus email atau nomor telepon dari ulasan.',
            'website.prohibited' => 'Ulasan belum dapat dikirim. Silakan isi kembali formulir.',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route($this->route('reviewType').'.show', $this->route('slug')).'#tulis-ulasan';
    }
}
