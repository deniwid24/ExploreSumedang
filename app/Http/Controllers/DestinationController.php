<?php

namespace App\Http\Controllers;

use App\Http\PublicCatalog;
use App\Http\Requests\DestinationSearchRequest;
use App\Http\VisitorReviews;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DestinationController extends Controller
{
    public function index(DestinationSearchRequest $request, PublicCatalog $catalog): View|Response
    {
        $filters = $request->filters();
        $isLodgingCatalog = $filters['category'] === PublicCatalog::LODGING;
        $legacyLodging = $isLodgingCatalog || ($filters['category'] !== ''
            && PublicCatalog::lodgingCategories(Category::query()->where('type', 'destination')->where('is_active', true))
                ->where('slug', $filters['category'])->exists());
        $destinations = $catalog->destinations(includeLodging: $legacyLodging);

        if ($filters['q'] !== '') {
            $name = strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']);
            $destinations->whereRaw("name LIKE ? ESCAPE '!'", ['%'.$name.'%']);
        }

        if ($filters['category'] !== '') {
            $destinations->whereHas('category', function (Builder $category) use ($filters): void {
                $category->where('slug', $filters['category']);
            });
        }

        $destinations = $catalog->withRatings($destinations)->latest('published_at')->latest('id')->paginate(9)->appends($filters);

        abort_if($destinations->currentPage() > $destinations->lastPage(), 404);

        $data = [
            'destinations' => $destinations,
            'categories' => Category::query()->where('type', 'destination')->where('is_active', true)
                ->when(! $legacyLodging, fn (Builder $categories) => $categories->whereNot(PublicCatalog::lodgingCategories(...)))
                ->when(! app()->environment(['local', 'testing']), fn (Builder $categories) => $categories->where('slug', 'not like', 'demo-%'))
                ->orderBy('sort_order')->orderBy('name')->get(),
            'filters' => $filters,
        ];

        $catalogView = $isLodgingCatalog ? 'wisata.penginapan' : 'wisata.index';
        $isPreview = app()->environment(['local', 'testing'])
            && $request->query('preview') === 'figma'
            && $filters['q'] === ''
            && ($filters['category'] === '' || $isLodgingCatalog)
            && $destinations->onFirstPage();

        if ($isPreview) {
            return response()->view($catalogView, $data + ['isPreview' => true], headers: ['Cache-Control' => 'private, no-store']);
        }

        if ($legacyLodging) {
            return view($catalogView, $data + ['isPreview' => false]);
        }

        return view('catalog.index', $data + [
            'catalogKey' => 'wisata',
            'catalogCategories' => $catalog->categories(),
            'paginator' => $destinations,
            'cards' => $destinations->getCollection()->map($catalog->card(...)),
            'isPreview' => false,
        ]);
    }

    public function show(string $slug, PublicCatalog $catalog): View
    {
        abort_if(strlen($slug) > 180, 404);

        $destination = $catalog->destinations(includeLodging: true)->where('slug', $slug)->firstOrFail();

        return view('wisata.show', ['destination' => $destination, 'detailData' => VisitorReviews::detail($destination)]);
    }
}
