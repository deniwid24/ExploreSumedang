<?php

namespace App\Http\Controllers;

use App\Http\PublicCatalog;
use App\Http\Requests\DestinationSearchRequest;
use App\Http\TourismListing;
use App\Http\VisitorReviews;
use App\Models\Umkm;
use App\Models\Category;
use App\Models\Destination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DestinationController extends Controller
{
    public function index(DestinationSearchRequest $request, PublicCatalog $catalog): View|Response
    {
        $filters = $request->filters();
        $isLodgingCatalog = $filters['category'] === PublicCatalog::LODGING;
        $includesLodging = $isLodgingCatalog || ($filters['category'] !== ''
            && PublicCatalog::lodgingCategories(Category::query()->where('type', 'destination')->where('is_active', true))
                ->where('slug', $filters['category'])->exists());
        $destinations = $catalog->destinations(includeLodging: $includesLodging);

        if ($filters['q'] !== '') {
            $name = strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']);
            $destinations->whereRaw("name LIKE ? ESCAPE '!'", ['%'.$name.'%']);
        }

        if ($filters['category'] !== '') {
            $destinations->whereHas('category', function (Builder $category) use ($filters): void {
                $category->where('slug', $filters['category']);
            });
        }

        if (($filters['district'] ?? '') !== '') {
            $destinations->where('district', $filters['district']);
        }

        if (($filters['ticket'] ?? '') === 'free') {
            $destinations->where('ticket_price', 0);
        } elseif (($filters['ticket'] ?? '') === 'paid') {
            $destinations->where('ticket_price', '>', 0);
        }

        if (in_array($filters['category'], ['', TourismListing::SLUG], true) && empty($filters['ticket'])) {
            $partners = TourismListing::partners($catalog);
            if ($filters['q'] !== '') {
                $pattern = '%'.$name.'%';
                $partners->where(fn (Builder $q) => $q
                    ->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('products', fn (Builder $products) => $products->published()
                        ->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])));
            }
            if (($filters['district'] ?? '') !== '') {
                $partners->where('district', $filters['district']);
            }
            $destinations = TourismListing::page($destinations, $partners, $catalog);
        } else {
            $destinations = $catalog->withRatings($destinations)->latest('published_at')->latest('id')->paginate(9);
        }
        $destinations->appends($filters);

        abort_if($destinations->currentPage() > $destinations->lastPage(), 404);

        $data = [
            'destinations' => $destinations,
            'categories' => Category::query()->where(function (Builder $types) use ($includesLodging): void {
                $types->where('type', 'destination');
                if (! $includesLodging) {
                    $types->orWhere(fn (Builder $q) => $q->where('type', 'umkm')->where('slug', TourismListing::SLUG));
                }
            })->where('is_active', true)
                ->when(! $includesLodging, fn (Builder $categories) => $categories->whereNot(PublicCatalog::lodgingCategories(...)))
                ->when(! app()->environment(['local', 'testing']), fn (Builder $categories) => $categories->where('slug', 'not like', 'demo-%'))
                ->orderBy('sort_order')->orderBy('name')->get(),
            'filterOptions' => $catalog->destinationFilterOptions($filters['category']),
            'filters' => $filters,
        ];

        $catalogView = $isLodgingCatalog ? 'wisata.penginapan' : 'wisata.index';
        $hasAdditionalFilters = count(array_diff_key($filters, ['q' => true, 'category' => true])) > 0;
        $isPreview = app()->environment(['local', 'testing'])
            && $request->query('preview') === 'figma'
            && $filters['q'] === ''
            && ($filters['category'] === '' || $isLodgingCatalog)
            && ! $hasAdditionalFilters
            && $destinations->onFirstPage();

        if ($isPreview) {
            return response()->view($catalogView, $data + ['isPreview' => true], headers: ['Cache-Control' => 'private, no-store']);
        }

        return view('catalog.index', $data + [
            'catalogKey' => $isLodgingCatalog ? 'penginapan' : 'wisata',
            'catalogCategories' => $catalog->categories(),
            'paginator' => $destinations,
            'showDestinationSummary' => $includesLodging,
            'cards' => $destinations->getCollection()->map(function (Destination|Umkm $destination) use ($catalog, $includesLodging): array {
                $card = $catalog->card($destination);
                if ($destination instanceof Umkm) {
                    $card['categoryKey'] = 'wisata';
                }
                if ($includesLodging) {
                    $card['summary'] = $destination->summary ?: $destination->description;
                }

                return $card;
            }),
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
