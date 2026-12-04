<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequireCurrentSession
{
    public const KEY = 'auth.session_revision';

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');

        if ($user instanceof User && (
            $user->isSuspendedPartner()
            || (int) $request->session()->get(self::KEY, 0) !== (int) $user->session_revision
        )) {
            Auth::guard('web')->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($user->isSuspendedPartner()) {
                $request->session()->flash('partner_account_suspended', true);
            }

            throw new AuthenticationException('Silakan masuk kembali.', ['web'], route($request->routeIs('admin.*') ? 'admin.login' : 'login'));
        }

        return $next($request);
    }
}
