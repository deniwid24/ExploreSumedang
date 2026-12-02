<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(LoginRequest $request): RedirectResponse
    {
        $portal = $request->portal();
        $allowedRoles = $portal === 'admin.login' ? ['admin'] : ['user', 'mitra'];
        $key = 'login:'.hash('sha256', $request->validated('email').'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.",
            ])->status(429)->redirectTo(route($portal));
        }

        RateLimiter::hit($key, 60);

        if (! Auth::guard('web')->attemptWhen(
            $request->safe()->only(['email', 'password']),
            fn (User $user): bool => in_array($user->role, $allowedRoles, true) && ! $user->isSuspendedPartner(),
            $request->boolean('remember'),
        )) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi tidak sesuai.'])
                ->redirectTo(route($portal));
        }

        RateLimiter::clear($key);
        $request->session()->forget('url.intended');
        $request->session()->regenerate();

        return to_route('dashboard');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $user = new User($request->safe()->only(['name', 'email', 'password']));
        $user->role = 'user';

        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => RegisterRequest::EMAIL_TAKEN])
                ->redirectTo(route('register'));
        }

        Auth::guard('web')->login($user);
        $request->session()->forget('url.intended');
        $request->session()->regenerate();

        return to_route('dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('home');
    }
}
