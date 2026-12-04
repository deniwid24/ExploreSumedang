<?php

namespace App\Http\Controllers;

use App\Http\PartnerEmailVerification;
use App\Http\PartnerRegistration;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\StorePartnerApplicationRequest;
use App\Models\PartnerApplication;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class PartnerApplicationController extends Controller
{
    public function create(PartnerRegistration $registration): Response
    {
        if (! $registration->isAvailable()) {
            return $this->closedRegistration();
        }

        $account = Auth::guard('web')->user();
        abort_if($account !== null && ! User::query()->whereKey($account->getKey())->where('role', 'user')->exists(), 403);

        $categories = $registration->eligibleCategories()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);
        if ($categories->isEmpty()) {
            return $this->closedRegistration();
        }

        return response()->view('auth.partner-register', [
            'categories' => $categories,
            'termsUrl' => $registration->termsUrl(),
            'termsVersion' => $registration->termsVersion(),
        ])->header('Cache-Control', 'private, no-store');
    }

    private function closedRegistration(): Response
    {
        return response()->view('auth.partner-registration-closed')->header('Cache-Control', 'private, no-store');
    }

    public function store(
        StorePartnerApplicationRequest $request,
        PartnerRegistration $registration,
        PartnerEmailVerification $verification,
    ): RedirectResponse {
        $existingAccount = $request->user('web');
        $credentials = $existingAccount === null ? [
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => Hash::make($request->validated('password')),
        ] : null;
        $details = $request->safe()->only(['owner_whatsapp', 'business_name', 'category_id', 'business_address']);

        $user = DB::transaction(function () use ($existingAccount, $credentials, $details, $registration): User {
            $user = $credentials === null
                ? User::query()->lockForUpdate()->findOrFail($existingAccount->getKey())
                : $this->createAccount($credentials);
            abort_unless($user->role === 'user', 403);

            $category = $registration->eligibleCategories()->whereKey($details['category_id'])->sharedLock()->first(['id']);

            if ($category === null) {
                throw ValidationException::withMessages([
                    'category_id' => StorePartnerApplicationRequest::INVALID_CATEGORY,
                ])->redirectTo(route('partner-applications.create'));
            }

            if ($existingAccount !== null && PartnerApplication::query()->whereBelongsTo($user)
                ->where('status', PartnerApplication::STATUS_PENDING)->where($details)->exists()) {
                throw ValidationException::withMessages([
                    'business_name' => 'Pengajuan yang sama masih menunggu peninjauan.',
                ])->redirectTo(route('partner-applications.create'));
            }

            $application = new PartnerApplication($details);
            $application->user()->associate($user);
            $application->terms_version = $registration->termsVersion();
            $application->terms_accepted_at = now();
            abort_unless($application->save(), 503);

            return $user;
        }, 3);

        if ($existingAccount === null) {
            Auth::guard('web')->login($user);
            $request->session()->forget('url.intended');
            $request->session()->regenerate();
        }

        if (! $user->hasVerifiedEmail()) {
            DB::afterCommit(function () use ($request, $user, $verification): void {
                try {
                    $notice = $verification->issue($user, $request->ip(), replace: false);
                } catch (Throwable) {
                    Log::warning('Challenge verifikasi email mitra belum dapat diterbitkan.');
                    $notice = PartnerEmailVerification::DELIVERY_FAILED;
                }

                if ($notice !== null) {
                    $request->session()->flash('partner_email_notice', $notice);
                }
            });

            return to_route('partner-email-verification.check');
        }

        return to_route('partner-applications.create')->with('partner_application_submitted', true);
    }

    /** @param array{name: string, email: string, password: string} $credentials */
    private function createAccount(array $credentials): User
    {
        $user = new User($credentials);
        $user->role = 'user';

        try {
            abort_unless($user->save(), 503);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => RegisterRequest::EMAIL_TAKEN])
                ->redirectTo(route('partner-applications.create'));
        }

        return $user;
    }
}
