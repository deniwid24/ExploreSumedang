<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePartnerPasswordRequest;
use App\Http\Requests\UpdatePartnerProfileRequest;
use App\Http\UpdateOwnAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartnerSettingsController extends Controller
{
    public function edit(Request $request): View
    {
        return view('mitra.settings', ['partner' => $request->user('web')]);
    }

    public function update(UpdatePartnerProfileRequest $request, UpdateOwnAccount $account): RedirectResponse
    {
        $account->name($request, 'mitra', $request->validated('name'));

        return to_route('mitra.settings.edit')->with('partner_status', 'Nama akun diperbarui.');
    }

    public function password(UpdatePartnerPasswordRequest $request, UpdateOwnAccount $account): RedirectResponse
    {
        $account->password($request, 'mitra', 'mitra.settings.edit', $request->validated('current_password'), $request->validated('password'));

        return to_route('mitra.settings.edit')->with('partner_status', 'Kata sandi diperbarui. Sesi lain perlu masuk kembali.');
    }
}
