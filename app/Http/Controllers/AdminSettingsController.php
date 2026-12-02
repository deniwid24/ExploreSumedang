<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAdminPasswordRequest;
use App\Http\Requests\UpdateAdminProfileRequest;
use App\Http\UpdateOwnAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminSettingsController extends Controller
{
    public function edit(Request $request): View
    {
        return view('admin.settings', ['administrator' => $request->user('web')]);
    }

    public function update(UpdateAdminProfileRequest $request, UpdateOwnAccount $account): RedirectResponse
    {
        $account->name($request, 'admin', $request->validated('name'));

        return to_route('admin.settings.edit')->with('admin_status', 'Nama administrator diperbarui.');
    }

    public function password(UpdateAdminPasswordRequest $request, UpdateOwnAccount $account): RedirectResponse
    {
        $account->password($request, 'admin', 'admin.settings.edit', $request->validated('current_password'), $request->validated('password'));

        return to_route('admin.settings.edit')->with('admin_status', 'Kata sandi diperbarui. Sesi lain perlu masuk kembali.');
    }
}
