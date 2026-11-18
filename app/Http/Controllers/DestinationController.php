<?php

namespace App\Http\Controllers;

use App\Http\Requests\DestinationSearchRequest;
use App\Models\Category;
use App\Models\Destination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DestinationController extends Controller
{
    private const LODGING_CATEGORY_SLUG = 'penginapan';

    public function index(DestinationSearchRequest $request): View|Response
    {
        $filters = $request->filters();
        $destinations = Destination::query()->publiclyVisible()->with(['category', 'images']);

        if ($filters['q'] !== '') {
            $destinations->where('name', 'like', '%'.$filters['q'].'%');
        }

        if ($filters['category'] !== '') {
            $destinations->whereHas('category', function (Builder $category) use ($filters): void {
                $category->where('slug', $filters['category']);
            });
        }

        $destinations = $destinations->latest('published_at')->latest('id')->paginate(9)->appends($filters);

        abort_if($destinations->currentPage() > $destinations->lastPage(), 404);

        $data = [
            'destinations' => $destinations,
            'categories' => Category::query()->where('type', 'destination')->where('is_active', true)
                ->orderBy('sort_order')->orderBy('name')->get(),
            'filters' => $filters,
        ];

        $isLodgingCatalog = $filters['category'] === self::LODGING_CATEGORY_SLUG
            && $data['categories']->contains(fn (Category $category): bool => $category->slug === self::LODGING_CATEGORY_SLUG);
        $catalogView = $isLodgingCatalog ? 'wisata.penginapan' : 'wisata.index';
        $isPreview = app()->environment(['local', 'testing'])
            && $request->query('preview') === 'figma'
            && $filters['q'] === ''
            && ($filters['category'] === '' || $isLodgingCatalog)
            && $destinations->onFirstPage();

        return $isPreview
            ? response()->view($catalogView, $data + ['isPreview' => true], headers: ['Cache-Control' => 'private, no-store'])
            : view($catalogView, $data + ['isPreview' => false]);
    }

    public function show(string $slug): View
    {
        abort_if(strlen($slug) > 180, 404);

        return view('wisata.show', [
            'destination' => Destination::query()->publiclyVisible()->with(['category', 'images'])
                ->where('slug', $slug)->firstOrFail(),
        ]);
    }
}
