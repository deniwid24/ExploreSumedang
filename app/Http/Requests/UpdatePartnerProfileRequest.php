<?php

namespace App\Http\Requests;

use App\Http\UpdateOwnAccount;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePartnerProfileRequest extends FormRequest
{
    protected $redirectRoute = 'mitra.settings.edit';

    public function authorize(): bool
    {
        return $this->user('web')?->role === 'mitra';
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return UpdateOwnAccount::profileRules();
    }
}
