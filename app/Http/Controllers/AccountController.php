<?php

namespace App\Http\Controllers;

use App\Http\PartnerRegistration;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __invoke(Request $request, PartnerRegistration $registration): View
    {
        $account = $request->user('web');
        $dashboardRoute = match ($account->role) {
            'admin' => 'admin.dashboard',
            'mitra' => 'mitra.dashboard',
            'user' => null,
            default => abort(403),
        };

        return view('auth.account', [
            'account' => $account,
            'applications' => $account->partnerApplications()->latest('id')->simplePaginate(10, ['id', 'business_name', 'status', 'created_at']),
            'canVerifyEmail' => ! $account->hasVerifiedEmail() && $account->hasPendingPartnerApplication(),
            'registrationAvailable' => $account->role === 'user' && $registration->isAvailable(),
            'dashboardRoute' => $dashboardRoute,
        ]);
    }
}
