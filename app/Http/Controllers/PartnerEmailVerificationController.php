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
    public function check(Request $request, PartnerEmailVerification $verification): Response|RedirectResponse
    {
        return $this->page($request, $verification, 'auth.partner-email-check');
    }

    public function show(Request $request, PartnerEmailVerification $verification): Response|RedirectResponse
    {
        return $this->page($request, $verification, 'auth.partner-email-verification');
    }

    private function page(Request $request, PartnerEmailVerification $verification, string $view): Response|RedirectResponse
    {
        $user = $request->user('web')->fresh();
        abort_unless($user?->hasPendingPartnerApplication(), 403);

        if ($user->hasVerifiedEmail()) {
            return to_route('dashboard');
        }

        return response()->view($view, $verification->state($user) + [
            'maskedEmail' => $this->maskEmail($user->email),
            'deliveryNotice' => $request->session()->get('partner_email_notice'),
        ]);
    }

    private function maskEmail(string $email): string
    {
        $separator = mb_strrpos($email, '@');
        if ($separator === false) {
            return '****';
        }

        $local = mb_substr($email, 0, $separator);
        $visible = mb_strlen($local) > 2 ? mb_substr($local, 0, 1).'****'.mb_substr($local, -1) : '****';

        return $visible.mb_substr($email, $separator);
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

        $page = $request->routeIs('partner-email-verification.check.resend')
            ? 'partner-email-verification.check'
            : 'partner-email-verification.show';

        return to_route($page)->with('partner_email_notice', $notice);
    }
}
