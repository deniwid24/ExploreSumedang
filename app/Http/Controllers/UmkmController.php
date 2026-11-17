<?php

namespace App\Http\Controllers;

use App\Http\Requests\UmkmSearchRequest;
use App\Models\Category;
use App\Models\Umkm;
use Illuminate\View\View;

class UmkmController extends Controller
{
    public function index(UmkmSearchRequest $request): View
    {
        $filters = $request->filters();
        $businesses = Umkm::query()->publiclyVisible()->with(['category', 'images']);

        if ($filters['q'] !== '') {
            $name = strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']);
            $businesses->whereRaw("name LIKE ? ESCAPE '!'", ['%'.$name.'%']);
        }

        if ($filters['category'] !== '') {
            $businesses->whereRelation('category', 'slug', $filters['category']);
        }

        $businesses = $businesses->latest('published_at')->latest('id')->paginate(9)->appends(array_filter($filters, fn (string $value): bool => $value !== ''));

        abort_if($businesses->currentPage() > $businesses->lastPage(), 404);

        return view('umkm.index', [
            'businesses' => $businesses,
            'categories' => Category::query()->where('type', 'umkm')->where('is_active', true)
                ->orderBy('sort_order')->orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    public function show(string $slug): View
    {
        abort_if(strlen($slug) > 180, 404);

        $business = Umkm::query()->publiclyVisible()->with(['category', 'images'])
            ->where('slug', $slug)->firstOrFail();

        abort_unless($business->slug === $slug, 404);

        return view('umkm.show', ['business' => $business]);
    }
}
