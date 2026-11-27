<?php

namespace App\Http\Controllers;

use App\Http\PartnerEmailVerification;
use App\Http\Requests\VerifyPartnerEmailRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class PartnerEmailVerificationController extends Controller
{
    public function show(Request $request, PartnerEmailVerification $verification): Response|RedirectResponse
    {
        $user = $request->user('web')->fresh();
        abort_unless($user?->hasPendingPartnerApplication(), 403);

        if ($user->hasVerifiedEmail()) {
            return to_route('dashboard');
        }

        return response()->view('auth.partner-email-verification', $verification->state($user))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(VerifyPartnerEmailRequest $request, PartnerEmailVerification $verification): RedirectResponse
    {
        if (! $verification->verify($request->user('web'), $request->validated('otp'))) {
            throw ValidationException::withMessages(['otp' => 'Kode verifikasi tidak valid atau sudah tidak berlaku.'])
                ->redirectTo(route('partner-email-verification.show'));
        }

        return to_route('dashboard');
    }

    public function resend(Request $request, PartnerEmailVerification $verification): RedirectResponse
    {
        $notice = $verification->issue($request->user('web'), $request->ip(), replace: true);

        if ($notice === null) {
            return to_route('dashboard');
        }

        return to_route('partner-email-verification.show')->with('partner_email_notice', $notice);
    }
}
