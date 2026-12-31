<?php

namespace App\Http\Controllers;

use App\Http\PasswordRecovery;
use App\Http\Requests\RegisterRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

use function Illuminate\Support\defer;

class PasswordResetController extends Controller
{
    private function form(bool $reset, string $key = '', ?string $problem = null): Response
    {
        return response()->view('auth.password-recovery', compact('reset', 'key', 'problem'), $problem ? 422 : 200, [
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    public function requestForm(): Response
    {
        return $this->form(false);
    }

    public function sendLink(Request $request, PasswordRecovery $recovery): RedirectResponse
    {
        $validator = Validator::make($request->request->all(), [
            'email' => ['bail', 'required', 'string', 'max:255', 'email'],
        ], ['email.*' => 'Masukkan alamat email yang valid.']);

        if ($validator->fails()) {
            return to_route('password.request')->withErrors($validator);
        }

        $email = Str::lower(trim($validator->validated()['email']));
        defer(static fn () => $recovery->send($email));

        return to_route('password.request')->with('recovery_requested', true);
    }

    public function resetForm(): Response
    {
        return $this->form(true);
    }

    public function update(Request $request, PasswordRecovery $recovery): Response|RedirectResponse
    {
        $key = $request->post('reset_key');
        if (! is_string($key) || ! preg_match(PasswordRecovery::KEY_PATTERN, $key)) {
            return $this->invalidLink();
        }

        $validator = Validator::make($request->request->all(), [
            'password' => RegisterRequest::passwordRules(),
        ], [
            'password.required' => 'Masukkan kata sandi baru.',
            'password.string' => 'Masukkan kata sandi yang valid.',
            'password.min' => 'Kata sandi harus memiliki minimal 12 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi harus sama.',
        ]);

        if ($validator->fails()) {
            // No sensitive fields in flashed input, redirects or query strings.
            return $this->form(true, $key, $validator->errors()->first('password'));
        }

        if (! $recovery->reset($key, $validator->validated()['password'])) {
            return $this->invalidLink();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login')->with('password_changed', true);
    }

    private function invalidLink(): RedirectResponse
    {
        return to_route('password.request')->withErrors([
            'link' => 'Tautan tidak valid, sudah digunakan, atau kedaluwarsa. Minta tautan baru.',
        ]);
    }
}
