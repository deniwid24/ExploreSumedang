<?php

namespace App\Http\Controllers;

use App\Http\AdminCatalog;
use App\Http\PublicCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminInsightsController extends Controller
{
    public function reviews(): View
    {
        return view('admin.reviews');
    }

    public function bino(Request $request, PublicCatalog $catalog): View
    {
        $filter = AdminCatalog::queryText($request, 'source', 20);
        $filter = in_array($filter, ['wisata', 'kuliner', 'umkm'], true) ? $filter : 'all';
        $search = AdminCatalog::queryText($request, 'q', 150);
        $destinations = $catalog->destinations();
        $businesses = $catalog->businesses()->whereHas('category', fn ($categories) => $categories->whereIn('slug', array_keys(PublicCatalog::BUSINESSES)));
        $destinationCount = (clone $destinations)->count();
        $businessCount = (clone $businesses)->count();

        $destinations->select(['name', 'slug', 'updated_at'])->selectRaw("'wisata' as source");
        $businesses->select(['name', 'slug', 'updated_at'])->selectRaw("'umkm' as source");
        $visible = match ($filter) {
            'wisata' => $destinations->toBase(),
            'kuliner' => $businesses->whereRelation('category', 'slug', 'kuliner')->toBase(),
            'umkm' => $businesses->toBase(),
            default => $destinations->toBase()->unionAll($businesses->toBase()),
        };
        $sources = DB::query()->fromSub($visible, 'catalog_sources')
            ->when($search !== '', fn ($query) => $query->whereRaw("name LIKE ? ESCAPE '!'", [AdminCatalog::literalSearch($search)]))
            ->orderBy('name')->orderBy('slug')->orderBy('source')->paginate(6)->appends(['source' => $filter, 'q' => $search]);

        return view('admin.bino-sources', [
            'sources' => $sources, 'filter' => $filter, 'search' => $search,
            'destinationCount' => $destinationCount, 'businessCount' => $businessCount,
            'topics' => BinoAiController::CATALOG_TOPICS,
        ]);
    }
}
