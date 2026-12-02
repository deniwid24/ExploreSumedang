<?php

namespace App\Http\Controllers;

use App\Http\PublicCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class BinoAiController extends Controller
{
    public function __invoke(PublicCatalog $catalog): View
    {
        $destination = $catalog->destinations()->latest('published_at')->latest('id')->first();
        $culinary = $catalog->businesses()
            ->whereHas('category', fn (Builder $query): Builder => $query->where('slug', 'kuliner'))
            ->latest('published_at')->latest('id')->first();

        return view('bino-ai.index', [
            'destination' => $destination === null ? null : $catalog->card($destination),
            'culinary' => $culinary === null ? null : $catalog->card($culinary),
        ]);
    }
}
