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

        $isPreview = app()->environment(['local', 'testing'])
            && $request->query('preview') === 'figma'
            && $filters === ['q' => '', 'category' => '']
            && $destinations->onFirstPage();

        return $isPreview
            ? response()->view('wisata.index', $data + ['isPreview' => true], headers: ['Cache-Control' => 'private, no-store'])
            : view('wisata.index', $data + ['isPreview' => false]);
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
