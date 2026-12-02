<?php

namespace App\Http\Controllers;

use App\Http\AdminCatalog;
use App\Http\AdminCatalogImages;
use App\Http\PartnerWorkspace;
use App\Http\PublicCatalog;
use App\Http\Requests\SavePartnerBusinessRequest;
use App\Http\VisitorReviews;
use App\Models\Umkm;
use App\Models\UmkmImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PartnerWorkspaceController extends Controller
{
    public function dashboard(Request $request, PartnerWorkspace $workspace, PublicCatalog $catalog): View
    {
        $selection = $workspace->selection($request);
        $business = $selection['business'];

        return view('mitra.dashboard', $selection + [
            'productCount' => $business?->products()->where('status', '!=', 'archived')->count() ?? 0,
            'reviewSummary' => VisitorReviews::summary($business),
            'recentReviews' => $business?->approvedReviews()->latest('id')->limit(2)->get() ?? collect(),
            'publicUrl' => $business && $catalog->businesses(includeLodging: true)->whereKey($business->getKey())->exists()
                ? route('umkm.show', $business->slug)
                : null,
        ]);
    }

    public function profile(Request $request, PartnerWorkspace $workspace): View
    {
        return view('mitra.profile', $workspace->selection($request) + [
            'categories' => $workspace->availableCategories()->orderBy('name')->pluck('name', 'id'),
            'days' => AdminCatalog::DAYS,
        ]);
    }

    public function update(SavePartnerBusinessRequest $request, string $business, PartnerWorkspace $workspace, AdminCatalogImages $images): RedirectResponse
    {
        $photo = $request->file('photo');
        $path = $photo === null ? null : $images->store($photo);

        try {
            $workspace->mutate($request, $business, function (Umkm $record) use ($request, $workspace, $images, $path): void {
                $categoryId = $request->validated('category_id');
                if ($categoryId !== null && (string) $categoryId !== (string) $record->category_id) {
                    if ($record->status !== 'draft' || $workspace->availableCategories()->whereKey($categoryId)->sharedLock()->first() === null) {
                        throw ValidationException::withMessages(['category_id' => 'Kategori hanya dapat diubah pada draf ke kategori usaha aktif.'])
                            ->redirectTo(route('mitra.profile.edit', ['usaha' => $record->getKey()]));
                    }
                    $record->category_id = $categoryId;
                }
                $record->fill($request->safe()->only(['name', 'description', 'address', 'district', 'latitude', 'longitude', 'contact_phone', 'contact_email']));
                $submittedHours = $request->validated('opening_hours');
                if ($submittedHours !== null) {
                    $hours = is_array($record->opening_hours) ? $record->opening_hours : [];
                    foreach ($submittedHours as $day => $schedule) {
                        if ($schedule === null) {
                            unset($hours[$day]);
                        } else {
                            $hours[$day] = $schedule;
                        }
                    }
                    $record->opening_hours = $hours ?: null;
                }
                abort_unless($record->save(), 503);

                if ($path !== null) {
                    $images->attach($record, $path, $request->validated('photo_alt'));
                    if ($request->boolean('make_cover')) {
                        $this->positionCover($record, $record->images()->where('path', $path)->firstOrFail());
                    }
                }
            });
        } catch (Throwable $error) {
            if ($path !== null) {
                $images->deleteFile($path);
            }
            if ($error instanceof ValidationException) {
                $error->redirectTo(route('mitra.profile.edit', ['usaha' => $business]));
            }
            throw $error;
        }

        return to_route('mitra.profile.edit', ['usaha' => $business])->with('partner_status', 'Profil usaha berhasil disimpan.');
    }

    public function photo(Request $request, string $business, string $image, PartnerWorkspace $workspace, AdminCatalogImages $images): StreamedResponse
    {
        $record = $workspace->business($request->user('web'), $business);

        return $images->response($record->images()->findOrFail($image));
    }

    public function cover(Request $request, string $business, string $image, PartnerWorkspace $workspace): RedirectResponse
    {
        $workspace->mutate($request, $business, function (Umkm $record) use ($image): void {
            $this->positionCover($record, $record->images()->findOrFail($image));
        });

        return to_route('mitra.profile.edit', ['usaha' => $business])->with('partner_status', 'Sampul usaha diperbarui.');
    }

    public function destroyPhoto(Request $request, string $business, string $image, PartnerWorkspace $workspace, AdminCatalogImages $images): RedirectResponse
    {
        $workspace->mutate($request, $business, function (Umkm $record) use ($image, $images): void {
            $photo = $record->images()->findOrFail($image);
            abort_unless($photo->delete(), 503);

            if ($photo->isManagedUpload()) {
                DB::afterCommit(fn () => $images->deleteFile($photo->path));
            }
        });

        return to_route('mitra.profile.edit', ['usaha' => $business])->with('partner_status', 'Foto dihapus dari galeri usaha.');
    }

    public function reviews(Request $request, PartnerWorkspace $workspace): View
    {
        $selection = $workspace->selection($request);
        $business = $selection['business'];
        $rating = VisitorReviews::ratingFilter($request);
        $reviews = $business?->approvedReviews()->when($rating !== '', fn ($query) => $query->where('rating', $rating))
            ->latest('id')->paginate(8)->appends(array_filter(['usaha' => $business->getKey(), 'rating' => $rating]));

        return view('mitra.reviews', $selection + ['reviews' => $reviews, 'rating' => $rating, 'summary' => VisitorReviews::summary($business)]);
    }

    /** Reserve unused positions outside the final range before changing the unique sort order. */
    private function positionCover(Umkm $business, UmkmImage $cover): void
    {
        $gallery = $business->images()->whereKeyNot($cover->getKey())->get()->prepend($cover);
        $occupied = $gallery->pluck('sort_order')->flip();
        $temporary = $gallery->count();
        foreach ($gallery as $image) {
            while ($occupied->has($temporary)) {
                $temporary++;
            }
            $image->sort_order = $temporary++;
            abort_unless($image->save(), 503);
        }
        foreach ($gallery as $index => $image) {
            $image->sort_order = $index;
            abort_unless($image->save(), 503);
        }
    }
}
