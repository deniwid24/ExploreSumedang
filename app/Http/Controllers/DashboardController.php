<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        return match ($request->user()->role) {
            'admin' => to_route('admin.dashboard'),
            'mitra' => to_route('mitra.dashboard'),
            'user' => to_route('account'),
            default => abort(403),
        };
    }
}
