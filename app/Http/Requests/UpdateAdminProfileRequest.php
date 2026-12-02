<?php

namespace App\Http\Requests;

use App\Http\UpdateOwnAccount;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAdminProfileRequest extends FormRequest
{
    protected $redirectRoute = 'admin.settings.edit';

    public function authorize(): bool
    {
        return $this->user('web')?->role === 'admin';
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return UpdateOwnAccount::profileRules();
    }
}
