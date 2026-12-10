<?php

namespace App\Http\Controllers;

use App\Http\PublicCatalog;
use App\Http\Requests\UmkmSearchRequest;
use App\Http\VisitorReviews;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class UmkmController extends Controller
{
    private const SOUVENIR_CATEGORY_SLUG = 'oleh-oleh';

    private const LOCAL_SERVICE_CATEGORY_SLUG = 'jasa-lokal';

    private const CULINARY_CATEGORY_SLUG = 'kuliner';

    public function index(UmkmSearchRequest $request, PublicCatalog $catalog): View|Response
    {
        $filters = $request->filters();
        $isCraftCatalog = $filters['category'] === UmkmSearchRequest::CRAFT_CATEGORY_SLUG;
        $craftCategory = null;
        $isV2Catalog = isset(PublicCatalog::BUSINESSES[$filters['category']]);
        $businesses = $catalog->businesses(includeLodging: ! $isV2Catalog && $filters['category'] !== '');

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

        $businesses = $catalog->withRatings($businesses)->latest('published_at')->latest('id')->paginate(9)->appends(array_filter($filters, fn (string $value): bool => $value !== ''));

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
                : $this->catalogView($catalog, $data);
        }

        $data = [
            'businesses' => $businesses,
            'categories' => Category::query()->where('type', 'umkm')->where('is_active', true)
                ->when($filters['category'] === '', fn (Builder $categories) => $categories->whereNot(PublicCatalog::lodgingCategories(...)))
                ->when(! app()->environment(['local', 'testing']), fn (Builder $categories) => $categories->where('slug', 'not like', 'demo-%'))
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

            if ($isPreview) {
                return response()->view($catalogView, $data + ['isPreview' => true], headers: ['Cache-Control' => 'private, no-store']);
            }
        }

        return $this->catalogView($catalog, $data);
    }

    private function catalogView(PublicCatalog $catalog, array $data): View
    {
        $category = $data['filters']['category'];
        $catalogKey = isset(PublicCatalog::BUSINESSES[$category]) || $category === self::LOCAL_SERVICE_CATEGORY_SLUG
            ? $category
            : 'umkm';

        return view('catalog.index', $data + [
            'catalogKey' => $catalogKey,
            'catalogHeading' => $catalogKey === 'umkm' ? $data['categories']->firstWhere('slug', $category)?->name : null,
            'catalogCategories' => $catalog->categories(),
            'paginator' => $data['businesses'],
            'cards' => $data['businesses']->getCollection()->map($catalog->card(...)),
            'isPreview' => false,
        ]);
    }

    public function show(Request $request, string $slug, PublicCatalog $catalog): View|Response
    {
        abort_if(strlen($slug) > 180, 404);

        $business = $catalog->businesses(includeLodging: true)
            ->where('slug', $slug)->firstOrFail();

        abort_unless($business->slug === $slug, 404);

        $isPreview = app()->environment(['local', 'testing'])
            && $request->query('preview') === 'figma'
            && $business->name === 'PNSEAFOOD'
            && $business->district === 'Tanjungsari'
            && $business->category->slug === 'kuliner'
            && ! $business->is_demo;
        $products = $business->products()->published()->orderBy('id')->paginate(12, pageName: 'produk');
        $data = ['business' => $business, 'products' => $products, 'isPreview' => $isPreview];

        return $isPreview
            ? response()->view('umkm.show-kuliner', $data, headers: ['Cache-Control' => 'private, no-store'])
            : view('umkm.show', $data + ['detailData' => VisitorReviews::detail($business)]);
    }
}
