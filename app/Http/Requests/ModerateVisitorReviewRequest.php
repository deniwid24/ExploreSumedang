<?php

namespace App\Http\Requests;

use App\Models\VisitorReview;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ModerateVisitorReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web')?->role === 'admin';
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'decision_reason' => ['required', 'string', 'max:1000'],
            'rejection_basis' => [
                Rule::excludeIf($this->route('decision') !== 'reject'),
                'required',
                Rule::in(array_keys(VisitorReview::REJECTION_BASES)),
            ],
            'rating' => ['missing'],
            'display_name' => ['missing'],
            'body' => ['missing'],
            'status' => ['missing'],
            'reviewed_by' => ['missing'],
            'reviewed_at' => ['missing'],
            'destination_id' => ['missing'],
            'umkm_id' => ['missing'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'decision_reason.required' => 'Tulis alasan keputusan moderasi.',
            'rejection_basis.required' => 'Pilih dasar penolakan yang sesuai.',
            'rejection_basis.in' => 'Pilih dasar penolakan yang sesuai.',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('admin.reviews.show', $this->route('review'));
    }
}
