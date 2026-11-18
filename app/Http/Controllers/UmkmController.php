<?php

namespace App\Http\Controllers;

use App\Http\Requests\UmkmSearchRequest;
use App\Models\Category;
use App\Models\Umkm;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class UmkmController extends Controller
{
    private const SOUVENIR_CATEGORY_SLUG = 'oleh-oleh';

    private const LOCAL_SERVICE_CATEGORY_SLUG = 'jasa-lokal';

    private const CULINARY_CATEGORY_SLUG = 'kuliner';

    public function index(UmkmSearchRequest $request): View|Response
    {
        $filters = $request->filters();
        $isCraftCatalog = $filters['category'] === UmkmSearchRequest::CRAFT_CATEGORY_SLUG;
        $craftCategory = null;
        $businesses = Umkm::query()->publiclyVisible()->with(['category', 'images']);

        if ($filters['q'] !== '') {
            $name = strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']);
            $businesses->whereRaw("name LIKE ? ESCAPE '!'", ['%'.$name.'%']);
        }

        if ($isCraftCatalog) {
            $craftCategory = Category::query()
                ->where('type', 'umkm')->where('is_active', true)
                ->firstWhere('slug', UmkmSearchRequest::CRAFT_CATEGORY_SLUG);

            if ($craftCategory?->slug !== UmkmSearchRequest::CRAFT_CATEGORY_SLUG) {
                $craftCategory = null;
            }

            $businesses->where('category_id', $craftCategory?->id);
        } elseif ($filters['category'] !== '') {
            $businesses->whereRelation('category', 'slug', $filters['category']);
        }

        $businesses = $businesses->latest('published_at')->latest('id')->paginate(9)->appends(array_filter($filters, fn (string $value): bool => $value !== ''));

        abort_if($businesses->currentPage() > $businesses->lastPage()
            && (! $isCraftCatalog || $craftCategory !== null), 404);

        if ($isCraftCatalog) {
            $isPreview = app()->environment(['local', 'testing'])
                && $request->query('preview') === 'figma'
                && $filters['q'] === ''
                && $businesses->currentPage() === 1;

            $data = [
                'businesses' => $businesses,
                'filters' => $filters,
                'craftCategoryAvailable' => $craftCategory !== null,
                'isPreview' => $isPreview,
            ];

            return $isPreview
                ? response()->view('umkm.kerajinan', $data, headers: ['Cache-Control' => 'private, no-store'])
                : view('umkm.kerajinan', $data);
        }

        $data = [
            'businesses' => $businesses,
            'categories' => Category::query()->where('type', 'umkm')->where('is_active', true)
                ->orderBy('sort_order')->orderBy('name')->get(),
            'filters' => $filters,
        ];

        $catalogView = match ($filters['category']) {
            self::SOUVENIR_CATEGORY_SLUG => 'umkm.oleh-oleh',
            self::LOCAL_SERVICE_CATEGORY_SLUG => 'umkm.jasa-lokal',
            self::CULINARY_CATEGORY_SLUG => 'umkm.kuliner',
            default => null,
        };

        if ($catalogView !== null
            && $data['categories']->contains(fn (Category $category): bool => $category->slug === $filters['category'])) {
            $isPreview = app()->environment(['local', 'testing'])
                && $request->query('preview') === 'figma'
                && $filters['q'] === ''
                && $businesses->onFirstPage();

            return $isPreview
                ? response()->view($catalogView, $data + ['isPreview' => true], headers: ['Cache-Control' => 'private, no-store'])
                : view($catalogView, $data + ['isPreview' => false]);
        }

        return view('umkm.index', $data);
    }

    public function show(Request $request, string $slug): View|Response
    {
        abort_if(strlen($slug) > 180, 404);

        $business = Umkm::query()->publiclyVisible()->with(['category', 'images'])
            ->where('slug', $slug)->firstOrFail();

        abort_unless($business->slug === $slug, 404);

        if ($business->name !== 'PNSEAFOOD'
            || $business->district !== 'Tanjungsari'
            || $business->category->slug !== 'kuliner'
            || $business->is_demo) {
            return view('umkm.show', ['business' => $business]);
        }

        $isPreview = app()->environment(['local', 'testing']) && $request->query('preview') === 'figma';
        $data = ['business' => $business, 'isPreview' => $isPreview];

        return $isPreview
            ? response()->view('umkm.show-kuliner', $data, headers: ['Cache-Control' => 'private, no-store'])
            : view('umkm.show-kuliner', $data);
    }
}
