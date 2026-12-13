<?php

namespace App\Http\Controllers;

use App\CatalogImportPackage;
use App\CatalogPhotoImport;
use App\Http\Middleware\RequireCurrentSession;
use App\Models\Destination;
use App\Models\Umkm;
use App\Models\UmkmProduct;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;
use stdClass;

class AdminCatalogPhotoReviewController extends Controller
{
    public function index(): View
    {
        return view('admin.catalog-photo-reviews', [
            'reviews' => DB::table(CatalogPhotoImport::TABLE)->orderByDesc('id')->paginate(20),
        ]);
    }

    public function show(string $review): View
    {
        $photo = $this->find($review);
        $target = $this->target($photo);

        return view('admin.catalog-photo-review-show', [
            'photo' => $photo,
            'target' => $target,
            'revision' => $this->revision($photo),
            'canApprove' => CatalogPhotoImport::isDraft($target),
            'origins' => CatalogPhotoImport::ORIGINS,
        ]);
    }

    public function preview(string $review): Response
    {
        $photo = $this->find($review);
        try {
            $image = CatalogImportPackage::preview($photo->batch, $photo->asset_path, $photo->sha256);
        } catch (InvalidArgumentException) {
            abort(404, '', ['Cache-Control' => 'private, no-store']);
        }

        return response($image['contents'], headers: [
            'Content-Type' => $image['mime'],
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    public function approve(Request $request, string $review): RedirectResponse
    {
        $fields = $request->validate([
            'revision' => ['required', 'string', 'size:64'],
            'origin' => ['required', Rule::in(array_keys(CatalogPhotoImport::ORIGINS))],
            'rights_evidence' => ['required', 'string', 'max:1000'],
            'confirmed' => ['accepted'],
        ], [
            'origin.required' => 'Pilih asal foto.',
            'origin.in' => 'Asal foto tidak valid.',
            'rights_evidence.required' => 'Isi bukti hak penggunaan foto.',
            'rights_evidence.max' => 'Bukti hak penggunaan maksimal 1000 karakter.',
            'confirmed.accepted' => 'Konfirmasi hak penggunaan foto untuk target ini.',
        ]);

        DB::transaction(function () use ($request, $review, $fields): void {
            $administrator = $this->lockAdministrator($request);
            $photo = $this->find($review, lock: true);
            $this->assertRevision($photo, $fields['revision']);
            abort_if($photo->approved_at !== null || ! CatalogPhotoImport::isDraft($this->target($photo)), 409);

            try {
                CatalogImportPackage::preview($photo->batch, $photo->asset_path, $photo->sha256);
            } catch (InvalidArgumentException) {
                throw ValidationException::withMessages(['rights_evidence' => 'Foto paket berubah atau tidak tersedia. Periksa kembali paket privat.']);
            }

            $this->query($review)->update([
                'origin' => $fields['origin'],
                'rights_evidence' => $fields['rights_evidence'],
                'approved_by' => $administrator->getKey(),
                'approved_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return to_route('admin.catalog-photo-reviews.show', $review)->with('admin_status', 'Hak penggunaan foto disetujui.');
    }

    public function withdraw(Request $request, string $review): RedirectResponse
    {
        $fields = $request->validate(['revision' => ['required', 'string', 'size:64']]);

        DB::transaction(function () use ($request, $review, $fields): void {
            $this->lockAdministrator($request);
            $photo = $this->find($review, lock: true);
            $this->assertRevision($photo, $fields['revision']);
            abort_if($photo->approved_at === null, 409);

            $this->query($review)->update([
                'origin' => null,
                'rights_evidence' => null,
                'approved_by' => null,
                'approved_at' => null,
                'updated_at' => now(),
            ]);
        });

        return to_route('admin.catalog-photo-reviews.show', $review)->with('admin_status', 'Persetujuan foto ditarik.');
    }

    private function query(string $review): Builder
    {
        return DB::table(CatalogPhotoImport::TABLE)->where('id', $review);
    }

    private function lockAdministrator(Request $request): User
    {
        $administrator = User::query()->lockForUpdate()->findOrFail($request->user('web')->getKey());
        abort_unless($administrator->role === 'admin'
            && (int) $administrator->session_revision === (int) $request->session()->get(RequireCurrentSession::KEY, 0), 403);

        return $administrator;
    }

    private function find(string $review, bool $lock = false): stdClass
    {
        return $this->query($review)->when($lock, fn (Builder $query): Builder => $query->lockForUpdate())->first() ?? abort(404);
    }

    private function target(stdClass $photo): Destination|Umkm|UmkmProduct|null
    {
        $model = CatalogPhotoImport::TARGETS[$photo->target_type] ?? null;

        return $model === null ? null : $model::query()->find($photo->target_id);
    }

    private function revision(stdClass $photo): string
    {
        return hash('sha256', serialize((array) $photo));
    }

    private function assertRevision(stdClass $photo, string $revision): void
    {
        abort_if($photo->attached_path !== null || ! hash_equals($this->revision($photo), $revision), 409);
    }
}
