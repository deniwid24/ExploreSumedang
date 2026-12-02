<?php

namespace App\Http\Controllers;

use App\Http\PublicCatalog;
use App\Http\Requests\StoreVisitorReviewRequest;
use App\Models\Destination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class VisitorReviewController extends Controller
{
    public function store(StoreVisitorReviewRequest $request, string $slug, PublicCatalog $catalog): RedirectResponse
    {
        abort_if(strlen($slug) > 180, 404);
        $type = $request->route('reviewType');
        $query = $type === 'wisata' ? $catalog->destinations(includeLodging: true) : $catalog->businesses(includeLodging: true);
        $redirect = route($type.'.show', $slug).'#tulis-ulasan';
        $query->without(['category', 'images'])->where('slug', $slug);
        $target = (clone $query)->firstOrFail(['id', 'slug']);
        abort_unless($target->slug === $slug, 404);

        $reservation = 'visitor-review:'.hash('sha256', $request->session()->token().'|'.$target->getTable().'|'.$target->getKey());
        if (! Cache::add($reservation, true, now()->addMinutes(10))) {
            throw ValidationException::withMessages(['rating' => 'Ulasan baru saja dikirim. Coba lagi dalam 10 menit.'])
                ->errorBag('visitorReview')->redirectTo($redirect);
        }

        try {
            DB::transaction(function () use ($request, $slug, $query, $target): void {
                $target = (clone $query)->lockForUpdate()->findOrFail($target->getKey());
                abort_unless($target->slug === $slug, 404);
                $target->category()->where('is_active', true)->where('type', $target instanceof Destination ? 'destination' : 'umkm')
                    ->sharedLock()->firstOrFail();

                $review = $target->reviews()->create($request->safe()->only(['rating', 'display_name', 'body']));
                abort_unless($review->exists, 503);
            }, 3);
        } catch (Throwable $exception) {
            Cache::forget($reservation);
            throw $exception;
        }

        return redirect($redirect)->with('review_status', 'Ulasan Anda dikirim dan menunggu moderasi.');
    }
}
