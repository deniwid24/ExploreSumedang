<?php

namespace App\Http\Controllers;

use App\Http\AdminCatalog;
use App\Http\AdminCatalogImages;
use App\Http\PartnerWorkspace;
use App\Http\PublicCatalog;
use App\Http\Requests\SavePartnerProductRequest;
use App\Models\Umkm;
use App\Models\UmkmProduct;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PartnerProductController extends Controller
{
    public function index(Request $request, PartnerWorkspace $workspace): View
    {
        $selection = $workspace->selection($request);
        $query = $selection['business']?->products();
        $q = AdminCatalog::queryText($request, 'q', 150);
        $kind = AdminCatalog::queryText($request, 'kind', 16);
        $status = AdminCatalog::queryText($request, 'status', 16);
        $availability = AdminCatalog::queryText($request, 'availability', 16);
        $kind = isset(UmkmProduct::KINDS[$kind]) ? $kind : '';
        $status = ($status === 'trashed' || isset(UmkmProduct::STATUSES[$status])) ? $status : '';
        $availability = in_array($availability, ['1', '0'], true) ? $availability : '';
        $filters = compact('q', 'kind', 'status', 'availability');
        $query?->when($q !== '', fn ($records) => $records->whereRaw("name LIKE ? ESCAPE '!'", [AdminCatalog::literalSearch($q)]))
            ->when($kind !== '', fn ($records) => $records->where('kind', $kind))
            ->when($status === 'trashed', fn ($records) => $records->onlyTrashed(),
                fn ($records) => $status === ''
                    ? $records->where('status', '!=', 'archived')
                    : $records->where('status', $status))
            ->when($availability !== '', fn ($records) => $records->where('is_available', $availability === '1'));

        $tourism = $selection['business']?->category?->slug === \App\Http\TourismListing::SLUG;

        return view('mitra.products', $selection + [
            'products' => $query?->orderBy('id', $tourism ? 'desc' : 'asc')->paginate(6)->appends(array_filter(
                $filters + ['usaha' => $selection['business']?->getKey()],
                fn (mixed $value): bool => $value !== '' && $value !== null,
            )),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request, string $business, PartnerWorkspace $workspace): View
    {
        $record = $workspace->business($request->user('web'), $business);

        return view('mitra.product-form', ['business' => $record, 'product' => new UmkmProduct]);
    }

    public function edit(Request $request, string $business, string $product, PartnerWorkspace $workspace): View
    {
        $record = $workspace->business($request->user('web'), $business);

        return view('mitra.product-form', ['business' => $record, 'product' => $record->products()->findOrFail($product)]);
    }

    public function store(SavePartnerProductRequest $request, string $business, PartnerWorkspace $workspace, AdminCatalogImages $images): RedirectResponse
    {
        return $this->save($request, $business, null, $workspace, $images);
    }

    public function update(SavePartnerProductRequest $request, string $business, string $product, PartnerWorkspace $workspace, AdminCatalogImages $images): RedirectResponse
    {
        return $this->save($request, $business, $product, $workspace, $images);
    }

    public function destroy(Request $request, string $business, string $product, PartnerWorkspace $workspace): RedirectResponse
    {
        $workspace->mutate($request, $business, function (Umkm $record) use ($product): void {
            $item = $record->products()->findOrFail($product);
            $item->status = 'archived';
            abort_unless($item->save(), 503);
        });

        return to_route('mitra.products.index', ['usaha' => $business])->with('partner_status', 'Produk diarsipkan.');
    }

    public function trash(Request $request, string $business, string $product, PartnerWorkspace $workspace): RedirectResponse
    {
        $request->validate(['confirm_trash' => ['required', 'accepted']]);
        $workspace->mutate($request, $business, function (Umkm $record) use ($product): void {
            $item = $record->products()->lockForUpdate()->findOrFail($product);
            $item->status = 'archived';
            abort_unless($item->save() && $item->delete(), 503);
        });

        return to_route('mitra.products.index', ['usaha' => $business])
            ->with('partner_status', 'Produk dipindahkan ke Sampah. Anda bisa memulihkannya sebagai draf.');
    }

    public function restore(Request $request, string $business, string $product, PartnerWorkspace $workspace): RedirectResponse
    {
        $workspace->mutate($request, $business, function (Umkm $record) use ($product): void {
            $item = $record->products()->onlyTrashed()->lockForUpdate()->findOrFail($product);
            $item->status = 'draft';
            abort_unless($item->restore(), 503);
        });

        return to_route('mitra.products.index', ['usaha' => $business, 'status' => 'draft'])
            ->with('partner_status', 'Produk dipulihkan sebagai draf. Periksa kembali sebelum menerbitkan.');
    }

    public function photo(Request $request, string $business, string $product, PartnerWorkspace $workspace, AdminCatalogImages $images): StreamedResponse
    {
        $record = $workspace->business($request->user('web'), $business);

        return $images->responsePath($record->products()->findOrFail($product)->photo_path);
    }

    public function publicPhoto(string $product, PublicCatalog $catalog, AdminCatalogImages $images): StreamedResponse
    {
        $item = UmkmProduct::query()->published()
            ->whereIn('umkm_id', $catalog->businesses(includeLodging: true)->select('id'))->findOrFail($product);

        return $images->responsePath($item->photo_path);
    }

    private function save(SavePartnerProductRequest $request, string $business, ?string $product, PartnerWorkspace $workspace, AdminCatalogImages $images): RedirectResponse
    {
        $photo = $request->file('photo');
        $path = $photo === null ? null : $images->store($photo);

        try {
            $workspace->mutate($request, $business, function (Umkm $record) use ($product, $request, $images, $path): void {
                $item = $product === null ? new UmkmProduct : $record->products()->findOrFail($product);
                $old = $item->photo_path;
                $item->fill($request->safe()->except('photo'));
                if ($path !== null) {
                    $item->photo_path = $path;
                    $item->photo_caption = null;
                }
                abort_unless($record->products()->save($item) !== false, 503);
                if ($path !== null && AdminCatalogImages::isManagedPath($old)) {
                    DB::afterCommit(fn () => $images->deleteFile($old));
                }
            });
        } catch (Throwable $error) {
            if ($path !== null) {
                $images->deleteFile($path);
            }
            throw $error;
        }

        return to_route('mitra.products.index', ['usaha' => $business])->with('partner_status', 'Produk berhasil disimpan.');
    }
}
