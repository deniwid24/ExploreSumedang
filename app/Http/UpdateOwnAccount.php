<?php

namespace App\Http;

use App\Http\Middleware\RequireCurrentSession;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

final class UpdateOwnAccount
{
    /** @return array<string, list<string>> */
    public static function profileRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['prohibited'],
            'role' => ['prohibited'],
            'user_id' => ['prohibited'],
            'email_verified_at' => ['prohibited'],
        ];
    }

    public function name(Request $request, string $role, string $name): void
    {
        DB::transaction(function () use ($request, $role, $name): void {
            $account = $this->lockAccount($request, $role);
            abort_unless($account->update(['name' => $name]), 503);
        }, 3);
    }

    public function password(Request $request, string $role, string $returnRoute, string $current, string $password): void
    {
        $account = DB::transaction(function () use ($request, $role, $returnRoute, $current, $password): User {
            $account = $this->lockAccount($request, $role);
            if (! Hash::check($current, $account->password)) {
                throw ValidationException::withMessages(['current_password' => 'Kata sandi saat ini tidak sesuai.'])
                    ->redirectTo(route($returnRoute));
            }

            $account->password = Hash::make($password);
            $account->revokeSessions();
            abort_unless($account->save(), 503);

            Password::broker('users')->deleteToken($account);

            return $account;
        }, 3);

        $guard = Auth::guard('web');
        $guard->setUser($account);
        Cookie::queue(Cookie::forget($guard->getRecallerName()));
        $request->session()->put(RequireCurrentSession::KEY, $account->session_revision);
        $request->session()->forget('url.intended');
        $request->session()->regenerate(true);
    }

    private function lockAccount(Request $request, string $role): User
    {
        $account = User::query()->lockForUpdate()->findOrFail($request->user('web')->getKey());
        abort_unless($account->role === $role && ! $account->isSuspendedPartner()
            && (int) $account->session_revision === (int) $request->session()->get(RequireCurrentSession::KEY, 0), 403);

        return $account;
    }
}
