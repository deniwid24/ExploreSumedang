<?php

namespace App\Http\Controllers;

use App\DailyFacts;
use App\Http\PartnerRegistration;
use App\Http\PublicCatalog;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(PublicCatalog $catalog, PartnerRegistration $registration, DailyFacts $dailyFacts): View
    {
        return view('home', [
            'catalogCategories' => $catalog->categories(),
            'cards' => $catalog->recommendations(),
            'registrationAvailable' => auth('web')->guest() && $registration->isAvailable(),
            'dailyFact' => $dailyFacts->today(),
        ]);
    }
}
