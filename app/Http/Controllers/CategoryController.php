<?php

namespace App\Http\Controllers;

use App\Http\PublicCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __invoke(Request $request, PublicCatalog $catalog): View
    {
        try {
            $validated = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route('kategori.index'));
        }

        $query = trim($validated['q'] ?? '');

        return view('kategori.index', [
            'catalogCategories' => $catalog->categories(withCounts: true),
            'cards' => $catalog->recommendations($query),
            'query' => $query,
        ]);
    }
}
