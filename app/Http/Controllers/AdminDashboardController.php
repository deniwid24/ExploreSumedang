<?php

namespace App\Http\Controllers;

use App\Http\PublicCatalog;
use App\Http\VisitorReviews;
use App\Models\Destination;
use App\Models\PartnerApplication;
use App\Models\Umkm;
use App\Models\UmkmProduct;
use App\Models\User;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(PublicCatalog $catalog): View
    {
        $destinations = Destination::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $businesses = Umkm::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $products = UmkmProduct::query()->whereHas('umkm')->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.dashboard', [
            'destinations' => $destinations,
            'businesses' => $businesses,
            'products' => $products,
            'visibleDestinations' => $catalog->destinations()->count(),
            'visibleBusinesses' => $catalog->businesses()->count(),
            'partners' => User::query()->where('role', 'mitra')->count(),
            'applications' => PartnerApplication::query()->count(),
            'pendingApplications' => PartnerApplication::query()->where('status', PartnerApplication::STATUS_PENDING)->count(),
            'newComplaints' => \App\Models\VisitorComplaint::query()->where('status', 'new')->count(),
            'reviewTotals' => VisitorReviews::totals(),
        ]);
    }
}
