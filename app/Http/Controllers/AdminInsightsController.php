<?php

namespace App\Http\Controllers;

use App\Http\AdminCatalog;
use App\Http\BinoCatalog;
use App\Http\BinoResponse;
use App\Http\BinoUsage;
use App\Http\GeminiProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class AdminInsightsController extends Controller
{
    public function bino(Request $request, BinoCatalog $catalog, GeminiProvider $provider, BinoUsage $usage): View
    {
        $filter = AdminCatalog::queryText($request, 'source', 20);
        $filter = in_array($filter, ['wisata', 'kuliner', 'umkm'], true) ? $filter : 'all';
        $search = AdminCatalog::queryText($request, 'q', 150);
        $destinations = $catalog->destinations();
        $businesses = $catalog->businesses();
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
            'productCount' => $catalog->products()->count(),
            'topics' => BinoAiController::CATALOG_TOPICS,
            'configuration' => $provider->configuration(),
            'model' => $provider->model(),
            'probe' => $provider->configuration() === 'configured' ? $provider->lastProbe() : null,
            'used' => $usage->used(),
            'limit' => $usage->limit(),
        ]);
    }

    public function probeBino(GeminiProvider $provider): RedirectResponse
    {
        try {
            $status = $provider->probe();
        } catch (Throwable) {
            $status = 'error';
        }

        return to_route('admin.bino.index')->with('admin_status', BinoResponse::statusLabel($status));
    }
}
