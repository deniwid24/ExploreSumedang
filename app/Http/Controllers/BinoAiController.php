<?php

namespace App\Http\Controllers;

use App\Http\PublicCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class BinoAiController extends Controller
{
    public const CATALOG_TOPICS = [
        ['food', 'Tahu Renyah Legendaris', 'tahu'],
        ['nature', 'Wisata Alam Citengah', 'Citengah'],
        ['craft', 'Sentra Anyaman Bambu', 'anyaman'],
        ['souvenir', 'Oleh-Oleh Khas', 'oleh-oleh'],
    ];

    public function __invoke(PublicCatalog $catalog): View
    {
        $destination = $catalog->withRatings($catalog->destinations())->latest('published_at')->latest('id')->first();
        $culinary = $catalog->withRatings($catalog->businesses())
            ->whereHas('category', fn (Builder $query): Builder => $query->where('slug', 'kuliner'))
            ->latest('published_at')->latest('id')->first();

        return view('bino-ai.index', [
            'prompts' => self::CATALOG_TOPICS,
            'destination' => $destination === null ? null : $catalog->card($destination),
            'culinary' => $culinary === null ? null : $catalog->card($culinary),
        ]);
    }
}
