<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Destination;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('home', [
            'destinations' => Destination::query()->publiclyVisible()
                ->with(['category', 'images'])
                ->latest('published_at')->latest('id')->limit(3)->get(),
            'categories' => Category::query()->where('type', 'destination')->where('is_active', true)
                ->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }
}
