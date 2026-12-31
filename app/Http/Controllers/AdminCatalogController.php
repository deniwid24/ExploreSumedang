<?php

namespace App\Http\Controllers;

use App\Http\AdminCatalog;
use App\Http\AdminCatalogImages;
use App\Http\PublicCatalog;
use App\Http\TourismListing;
use App\Http\Requests\SaveCatalogRecordRequest;
use App\Models\Destination;
use App\Models\Umkm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AdminCatalogController extends Controller
{
    public function index(Request $request): View
    {
        $catalog = AdminCatalog::forRequest($request);
        $filters = $catalog->filters($request);
        $query = $catalog->records();
        $totals = (clone $query)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $districts = (clone $query)->distinct()->count('district');

        $partners = $catalog->destination ? TourismListing::partners() : null;
        if ($partners) {
            foreach ((clone $partners)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status') as $status => $count) {
                $totals->put($status, $totals->get($status, 0) + $count);
            }
        }

        foreach (array_filter([$query, $partners]) as $recordsQuery) {
            if ($filters['q'] !== '') {
                $pattern = AdminCatalog::literalSearch($filters['q']);
                $recordsQuery->where(fn (Builder $records) => $records
                    ->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("district LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("address LIKE ? ESCAPE '!'", [$pattern]));
            }
            $recordsQuery->when($filters['status'], fn (Builder $records, string $status) => $records->where('status', $status))
                ->when($filters['category'], fn (Builder $records, string $slug) => $records->whereRelation('category', 'slug', $slug))
                ->when($filters['category_id'], fn (Builder $records, string $id) => $records->where('category_id', $id))
                ->with(['category', 'images']);
        }
        if (! $catalog->destination) {
            $query->with('owner:id,name');
        }

        return view('admin.catalog-index', [
            'catalog' => $catalog,
            'filters' => $filters,
            'totals' => $totals,
            'districts' => $districts,
            'categories' => $catalog->categories()
                ->when($catalog->destination, fn (Builder $q) => $q->orWhere(fn (Builder $c) => $c->where('type', 'umkm')->where('slug', TourismListing::SLUG)))
                ->orderBy('name')->get(),
            'records' => ($partners ? TourismListing::page($query, $partners) : $query->latest('updated_at')->latest('id')->paginate(6))
                ->appends(array_filter($filters)),
        ]);
    }

    public function create(Request $request): View
    {
        $catalog = AdminCatalog::forRequest($request);

        return $this->form($catalog, $catalog->makeRecord());
    }

    public function store(SaveCatalogRecordRequest $request, AdminCatalogImages $images): RedirectResponse
    {
        return $this->save($request, $images, null);
    }

    public function show(Request $request, string $record, PublicCatalog $public): View
    {
        $catalog = AdminCatalog::forRequest($request);
        $model = $catalog->records()->with(['category', 'images'])->findOrFail($record);
        $visible = $catalog->destination ? $public->destinations(includeLodging: true) : $public->businesses(includeLodging: true);

        return view('admin.catalog-show', [
            'catalog' => $catalog,
            'record' => $model,
            'publicUrl' => $visible->whereKey($model->getKey())->exists()
                ? route($catalog->destination ? 'wisata.show' : 'umkm.show', $model->slug)
                : null,
        ]);
    }

    public function edit(Request $request, string $record): View
    {
        $catalog = AdminCatalog::forRequest($request);

        return $this->form($catalog, $catalog->records()->with('images')->findOrFail($record));
    }

    public function update(SaveCatalogRecordRequest $request, string $record, AdminCatalogImages $images): RedirectResponse
    {
        return $this->save($request, $images, $record);
    }

    public function destroy(Request $request, string $record): RedirectResponse
    {
        $catalog = AdminCatalog::forRequest($request);
        DB::transaction(function () use ($catalog, $record): void {
            $catalog->records()->lockForUpdate()->findOrFail($record)->delete();
        }, 3);

        return redirect()->to($catalog->route('index'))->with('admin_status', 'Data dihapus dari daftar dan katalog publik.');
    }

    public function photo(Request $request, string $record, string $image, AdminCatalogImages $images): StreamedResponse
    {
        $catalog = AdminCatalog::forRequest($request);
        $model = $catalog->records()->findOrFail($record);

        return $images->response($model->images()->findOrFail($image));
    }

    public function destroyPhoto(Request $request, string $record, string $image, AdminCatalogImages $images): RedirectResponse
    {
        $catalog = AdminCatalog::forRequest($request);
        DB::transaction(function () use ($catalog, $record, $image, $images): void {
            $model = $catalog->records()->lockForUpdate()->findOrFail($record);
            $photo = $model->images()->findOrFail($image);
            $photo->delete();
            if ($photo->isManagedUpload()) {
                DB::afterCommit(fn () => $images->deleteFile($photo->path));
            }
        }, 3);

        return redirect()->to($catalog->route('edit', ['record' => $record]))->with('admin_status', 'Foto dilepas dari galeri.');
    }

    private function form(AdminCatalog $catalog, Destination|Umkm $record): View
    {
        return view('admin.catalog-form', [
            'catalog' => $catalog,
            'record' => $record,
            'categories' => $catalog->categories()->orderBy('name')->get(),
        ]);
    }

    private function save(SaveCatalogRecordRequest $request, AdminCatalogImages $images, ?string $record): RedirectResponse
    {
        $catalog = AdminCatalog::forRequest($request);
        if ($record !== null) {
            $catalog->records()->findOrFail($record);
        }
        $photo = $request->file('photo');
        $path = $photo === null ? null : $images->store($photo);

        try {
            $model = DB::transaction(function () use ($catalog, $record, $request, $images, $path): Destination|Umkm {
                $model = $record === null ? $catalog->makeRecord() : $catalog->records()->lockForUpdate()->findOrFail($record);
                $category = $catalog->categories()->whereKey($request->validated('category_id'))->sharedLock()->first();
                if ($category === null || (! $category->is_active && $request->validated('status') === 'published')) {
                    throw ValidationException::withMessages(['category_id' => 'Gunakan kategori yang sesuai dan aktif untuk menerbitkan data.']);
                }

                $model->fill($request->safe()->except(['photo', 'photo_alt', 'status', 'opening_hours']));
                if ($request->validated('opening_hours') !== null) {
                    $legacy = is_array($model->opening_hours) ? array_diff_key($model->opening_hours, AdminCatalog::DAYS) : [];
                    $hours = $legacy + array_filter($request->validated('opening_hours'), fn (?string $value): bool => $value !== null);
                    $model->opening_hours = $hours ?: null;
                }
                $model->status = $request->validated('status');
                $model->published_at = $model->status === 'published' ? ($model->published_at ?? now()) : null;
                if ($record === null && $model instanceof Destination) {
                    $model->created_by = $request->user('web')->getKey();
                }
                $model->save();
                if ($path !== null) {
                    $images->attach($model, $path, $request->validated('photo_alt'));
                }

                return $model;
            }, 3);
        } catch (Throwable $exception) {
            if ($path !== null) {
                $images->deleteFile($path);
            }
            if ($exception instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['slug' => 'Slug sudah digunakan.']);
            }
            throw $exception;
        }

        return redirect()->to($catalog->route('show', ['record' => $model->getKey()]))->with('admin_status', 'Data berhasil disimpan.');
    }
}
