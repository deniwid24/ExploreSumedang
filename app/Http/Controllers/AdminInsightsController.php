<?php

namespace App\Http\Controllers;

use App\Http\AdminCatalog;
use App\Http\BinoCatalog;
use App\Http\BinoResponse;
use App\Http\BinoUsage;
use App\Http\GeminiProvider;
use App\Models\BinoQuickPrompt;
use Illuminate\Http\JsonResponse;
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
            'quickPrompts' => BinoQuickPrompt::query()->where('is_active', true)->orderBy('sort_order')->latest('id')->get(),
            'configuration' => $provider->configuration(),
            'model' => $provider->model(),
            'probe' => $provider->configuration() === 'configured' ? $provider->lastProbe() : null,
            'used' => $usage->used(),
            'limit' => $usage->limit(),
        ]);
    }

    public function probeBino(Request $request, GeminiProvider $provider): RedirectResponse|JsonResponse
    {
        try {
            $status = $provider->probe();
        } catch (Throwable) {
            $status = 'error';
        }

        $probe = $provider->lastProbe();
        $label = BinoResponse::statusLabel($status);
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => $status === 'verified',
                'status' => $status,
                'message' => $label,
                'checked_at' => $probe['checked_at'] ?? now()->format('d M Y H:i T'),
            ]);
        }

        return $status === 'verified'
            ? to_route('admin.bino.index')->with('admin_status', $label)
            : to_route('admin.bino.index')->with('admin_status_error', $label);
    }

    public function storeQuickPrompt(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:80'],
            'prompt' => ['required', 'string', 'max:500'],
            'icon' => ['required', 'string', 'in:nature,food,craft,souvenir'],
        ], [
            'label.required' => 'Judul quick prompt wajib diisi.',
            'prompt.required' => 'Teks prompt wajib diisi.',
            'icon.in' => 'Ikon quick prompt tidak valid.',
        ]);

        BinoQuickPrompt::query()->create([
            ...$validated,
            'sort_order' => (int) BinoQuickPrompt::query()->max('sort_order') + 1,
        ]);

        return to_route('admin.bino.index')->with('admin_status', 'Quick prompt berhasil disimpan.');
    }
}
