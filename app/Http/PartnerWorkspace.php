<?php

namespace App\Http;

use App\Http\Middleware\RequireCurrentSession;
use App\Models\Category;
use App\Models\PartnerApplication;
use App\Models\Umkm;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class PartnerWorkspace
{
    /** @return Builder<Umkm> */
    public function businesses(User $user): Builder
    {
        $approved = PartnerApplication::query()->whereBelongsTo($user)
            ->where('status', PartnerApplication::STATUS_APPROVED)->whereNotNull('approved_umkm_id');

        return $user->umkms()->getQuery()->whereIn('umkms.id', $approved->select('approved_umkm_id'));
    }

    /** @return array{businesses: Collection<int, Umkm>, business: ?Umkm} */
    public function selection(Request $request): array
    {
        $user = $request->user('web');
        $businesses = $this->businesses($user)->with(['category', 'images'])->orderBy('id')->get();
        $id = $request->query('usaha');
        $business = $id === null ? $businesses->first() : $businesses->first(fn (Umkm $business): bool => (string) $business->getKey() === $id);
        abort_if($id !== null && $business === null, 404);

        if ($business !== null) {
            Gate::forUser($user)->authorize('view', $business);
        }

        return compact('businesses', 'business');
    }

    public function business(User $user, string $id): Umkm
    {
        $business = $this->businesses($user)->findOrFail($id);
        Gate::forUser($user)->authorize('view', $business);

        return $business;
    }

    /** @param Closure(Umkm): void $change */
    public function mutate(Request $request, string $id, Closure $change): void
    {
        DB::transaction(function () use ($request, $id, $change): void {
            $user = User::query()->lockForUpdate()->findOrFail($request->user('web')->getKey());
            abort_unless($user->role === 'mitra' && ! $user->isSuspendedPartner()
                && (int) $user->session_revision === (int) $request->session()->get(RequireCurrentSession::KEY, 0), 403);

            $business = $this->businesses($user)->lockForUpdate()->findOrFail($id);
            Gate::forUser($user)->authorize('update', $business);
            $change($business);
        }, 3);
    }

    /** @return Builder<Category> */
    public function availableCategories(): Builder
    {
        return Category::query()->where('type', 'umkm')->where('is_active', true)
            ->whereIn('slug', [...array_keys(PublicCatalog::BUSINESSES), TourismListing::SLUG]);
    }
}
