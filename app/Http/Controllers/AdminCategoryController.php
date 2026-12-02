<?php

namespace App\Http\Controllers;

use App\Http\AdminCatalog;
use App\Http\PublicCatalog;
use App\Http\Requests\SaveCategoryRequest;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminCategoryController extends Controller
{
    public function index(Request $request): View
    {
        $search = AdminCatalog::queryText($request, 'q', 150);
        $type = AdminCatalog::queryText($request, 'type', 16);
        $active = AdminCatalog::queryText($request, 'active', 1);
        $usage = AdminCatalog::queryText($request, 'usage', 16);
        $query = $this->withUsage();
        if ($search !== '') {
            $pattern = AdminCatalog::literalSearch($search);
            $query->where(fn (Builder $categories) => $categories
                ->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("slug LIKE ? ESCAPE '!'", [$pattern]));
        }
        if (in_array($type, ['destination', 'umkm'], true)) {
            $query->where('type', $type);
        }
        if (in_array($active, ['0', '1'], true)) {
            $query->where('is_active', $active === '1');
        }
        if ($usage === 'used') {
            $query->where(fn (Builder $categories) => $categories
                ->whereHas('destinations', fn (Builder $records) => $records->withTrashed())
                ->orWhereHas('umkms', fn (Builder $records) => $records->withTrashed())
                ->orHas('partnerApplications'));
        } elseif ($usage === 'unused') {
            $query->whereDoesntHave('destinations', fn (Builder $records) => $records->withTrashed())
                ->whereDoesntHave('umkms', fn (Builder $records) => $records->withTrashed())
                ->doesntHave('partnerApplications');
        }

        return view('admin.category-index', [
            'categories' => $query->orderBy('sort_order')->orderBy('name')->orderBy('id')->paginate(6)
                ->appends(['q' => $search, 'type' => $type, 'active' => $active, 'usage' => $usage]),
            'search' => $search,
            'type' => $type,
            'active' => $active,
            'usage' => $usage,
            'activeCount' => Category::query()->where('is_active', true)->count(),
            'distribution' => Category::query()->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type'),
        ]);
    }

    public function create(): View
    {
        return view('admin.category-form', ['category' => new Category, 'protected' => false, 'used' => false]);
    }

    public function store(SaveCategoryRequest $request): RedirectResponse
    {
        return $this->save($request, null);
    }

    public function show(string $category): View
    {
        $record = $this->withUsage()->findOrFail($category);

        return view('admin.category-show', ['category' => $record, 'protected' => $this->protected($record)]);
    }

    public function edit(string $category): View
    {
        $record = $this->withUsage()->findOrFail($category);

        return view('admin.category-form', [
            'category' => $record,
            'protected' => $this->protected($record),
            'used' => $this->used($record),
        ]);
    }

    public function update(SaveCategoryRequest $request, string $category): RedirectResponse
    {
        return $this->save($request, $category);
    }

    public function destroy(string $category): RedirectResponse
    {
        DB::transaction(function () use ($category): void {
            $record = Category::query()->lockForUpdate()->findOrFail($category);
            if ($this->protected($record) || $this->referencesExist($record)) {
                throw ValidationException::withMessages(['category' => 'Kategori inti atau yang masih digunakan tidak dapat dihapus.'])
                    ->redirectTo(route('admin.categories.show', $category));
            }
            $record->delete();
        }, 3);

        return to_route('admin.categories.index')->with('admin_status', 'Kategori dihapus.');
    }

    private function save(SaveCategoryRequest $request, ?string $category): RedirectResponse
    {
        try {
            $record = DB::transaction(function () use ($request, $category): Category {
                $record = $category === null ? new Category : Category::query()->lockForUpdate()->findOrFail($category);
                $protected = $record->exists && $this->protected($record);
                $record->fill($request->validated());

                if ($protected && $record->isDirty('slug')) {
                    throw ValidationException::withMessages(['slug' => 'Slug kategori inti tidak dapat diubah.']);
                }
                if ($record->exists && $record->isDirty('type') && ($protected || $this->referencesExist($record))) {
                    throw ValidationException::withMessages(['type' => 'Tipe kategori inti atau yang masih digunakan tidak dapat diubah.']);
                }
                $expectedType = match (true) {
                    $record->slug === 'wisata' => 'destination',
                    isset(PublicCatalog::BUSINESSES[$record->slug]), $record->slug === 'jasa-lokal' => 'umkm',
                    default => null,
                };
                if ($record->isDirty('slug') && $expectedType !== null && $record->type !== $expectedType) {
                    throw ValidationException::withMessages(['type' => 'Tipe harus sesuai dengan penggunaan slug ini di katalog publik.']);
                }
                $record->save();

                return $record;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => 'Slug kategori sudah digunakan.']);
        }

        return to_route('admin.categories.show', $record)->with('admin_status', 'Kategori berhasil disimpan.');
    }

    /** @return Builder<Category> */
    private function withUsage(): Builder
    {
        return Category::query()->withCount([
            'destinations' => fn (Builder $destinations) => $destinations->withTrashed(),
            'umkms' => fn (Builder $businesses) => $businesses->withTrashed(),
            'partnerApplications',
        ]);
    }

    private function used(Category $category): bool
    {
        return ($category->destinations_count + $category->umkms_count + $category->partner_applications_count) > 0;
    }

    private function referencesExist(Category $category): bool
    {
        return $category->destinations()->withTrashed()->exists()
            || $category->umkms()->withTrashed()->exists()
            || $category->partnerApplications()->exists();
    }

    private function protected(Category $category): bool
    {
        return in_array($category->slug, array_merge(
            ['wisata', PublicCatalog::LODGING, 'jasa-lokal'],
            array_keys(PublicCatalog::BUSINESSES),
            config('partner-registration.category_slugs.destination', []),
            config('partner-registration.category_slugs.umkm', []),
        ), true) || mb_strtolower(trim($category->name)) === PublicCatalog::LODGING;
    }
}
