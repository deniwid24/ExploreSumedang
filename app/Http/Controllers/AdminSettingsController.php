<?php

namespace App\Http\Controllers;

use App\Http\Middleware\RequireCurrentSession;
use App\Http\Requests\UpdateAdminPasswordRequest;
use App\Http\Requests\UpdateAdminProfileRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminSettingsController extends Controller
{
    public function edit(Request $request): View
    {
        return view('admin.settings', ['administrator' => $request->user('web')]);
    }

    public function update(UpdateAdminProfileRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $administrator = $this->lockAdministrator($request);
            abort_unless($administrator->update($request->safe()->only(['name'])), 503);
        }, 3);

        return to_route('admin.settings.edit')->with('admin_status', 'Nama administrator diperbarui.');
    }

    public function password(UpdateAdminPasswordRequest $request): RedirectResponse
    {
        $administrator = DB::transaction(function () use ($request): User {
            $administrator = $this->lockAdministrator($request);
            if (! Hash::check($request->validated('current_password'), $administrator->password)) {
                throw ValidationException::withMessages(['current_password' => 'Kata sandi saat ini tidak sesuai.'])
                    ->redirectTo(route('admin.settings.edit'));
            }

            $administrator->password = Hash::make($request->validated('password'));
            $administrator->revokeSessions();
            abort_unless($administrator->save(), 503);

            return $administrator;
        }, 3);

        $guard = Auth::guard('web');
        $guard->setUser($administrator);
        Cookie::queue(Cookie::forget($guard->getRecallerName()));
        $request->session()->put(RequireCurrentSession::KEY, $administrator->session_revision);
        $request->session()->forget('url.intended');
        $request->session()->regenerate(true);

        return to_route('admin.settings.edit')->with('admin_status', 'Kata sandi diperbarui. Sesi lain perlu masuk kembali.');
    }

    private function lockAdministrator(Request $request): User
    {
        $administrator = User::query()->lockForUpdate()->findOrFail($request->user('web')->getKey());
        abort_unless($administrator->role === 'admin'
            && (int) $administrator->session_revision === (int) $request->session()->get(RequireCurrentSession::KEY, 0), 403);

        return $administrator;
    }
}
