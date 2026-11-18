<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CategoryController extends Controller
{
    private const CARDS = [
        ['key' => 'kuliner', 'title' => 'Kuliner', 'description' => 'Tahu legendaris &…', 'kind' => 'umkm', 'countLabel' => 'Tempat'],
        ['key' => 'wisata', 'title' => 'Wisata', 'description' => 'Curug, perbukitan &…', 'kind' => 'destination', 'countLabel' => 'Destinasi'],
        ['key' => 'kerajinan', 'title' => 'Kerajinan', 'description' => 'Anyaman bambu & seni', 'kind' => 'umkm', 'countLabel' => 'Pengrajin'],
        ['key' => 'oleh-oleh', 'title' => 'Oleh-Oleh', 'description' => 'Ubi madu Cilembu &…', 'kind' => 'umkm', 'countLabel' => 'Toko'],
        ['key' => 'penginapan', 'title' => 'Penginapan', 'description' => 'Resor bukit, villa &…', 'kind' => 'destination', 'countLabel' => 'Properti'],
        ['key' => 'jasa-lokal', 'title' => 'Jasa Lokal', 'description' => 'Pemandu wisata &…', 'kind' => 'umkm', 'countLabel' => 'Layanan'],
    ];

    public function __invoke(Request $request): View
    {
        try {
            $validated = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route('kategori.index'));
        }

        $query = trim($validated['q'] ?? '');

        $categories = Category::query()->where('is_active', true)
            ->withCount([
                'destinations as public_destinations_count' => fn (Builder $records): Builder => $records->publiclyVisible(),
                'umkms as public_umkms_count' => fn (Builder $records): Builder => $records->publiclyVisible(),
            ])
            ->orderBy('sort_order')->orderBy('id');

        if ($query !== '') {
            $escaped = strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']);
            $matchPublicNames = fn (Builder $records): Builder => $records->publiclyVisible()
                ->whereRaw("name LIKE ? ESCAPE '!'", ['%'.$escaped.'%']);

            $categories->withExists([
                'destinations as public_destination_matches' => $matchPublicNames,
                'umkms as public_umkm_matches' => $matchPublicNames,
            ]);
        }

        $activeCategories = $categories->get()->filter(
            fn (Category $category): bool => preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $category->slug) === 1,
        )->groupBy('type');

        $canonicalSlugs = array_column(self::CARDS, 'key');
        $cards = collect(self::CARDS)->map(function (array $card) use ($activeCategories, $canonicalSlugs): array {
            $available = $activeCategories->get($card['kind'], collect());
            $isCraftCatalog = $card['key'] === 'kerajinan';
            $category = $available->firstWhere('slug', $card['key']);

            if (! $isCraftCatalog && $category === null) {
                $category = $available->first(fn (Category $category): bool => ! in_array($category->slug, $canonicalSlugs, true)
                    && Str::slug($category->name) === $card['key']);
            }

            $isDestination = $card['kind'] === 'destination';
            $route = $isDestination ? 'wisata.index' : 'umkm.index';
            $categorySlug = $isCraftCatalog ? $card['key'] : $category?->slug;

            return [
                'key' => $card['key'],
                'title' => $card['title'],
                'description' => $card['description'],
                'icon' => $card['key'],
                'url' => route($route, $categorySlug !== null ? ['category' => $categorySlug] : []),
                'publishedCount' => $category === null ? null : (int) $category->getAttribute(
                    $isDestination ? 'public_destinations_count' : 'public_umkms_count',
                ),
                'countLabel' => $card['countLabel'],
                'matchesPublicNames' => (bool) $category?->getAttribute(
                    $isDestination ? 'public_destination_matches' : 'public_umkm_matches',
                ),
            ];
        });

        if ($query !== '') {
            $cards = $cards->filter(fn (array $card): bool => $card['matchesPublicNames']
                || Str::contains($card['title'].' '.$card['description'], $query, ignoreCase: true))->values();
        }

        return view('kategori.index', [
            'cards' => $cards,
            'query' => $query,
        ]);
    }
}
