<?php

namespace App\Http;

use App\Models\Umkm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class TourismListing
{
    public const SLUG = 'jasa-wisata';

    public static function partners(?PublicCatalog $catalog = null): Builder
    {
        return ($catalog ? $catalog->businesses() : Umkm::query()->with(['category', 'images']))
            ->whereHas('category', fn (Builder $q) => $q->where('type', 'umkm')->where('slug', self::SLUG));
    }

    public static function productKinds(?Umkm $business): array
    {
        $kinds = \App\Models\UmkmProduct::KINDS;
        if ($business?->category?->slug !== self::SLUG) {
            return $kinds;
        }

        return ['other' => 'Produk wisata'] + $kinds;
    }

    // Paginate typed keys first. The same ID can exist in both tables.
    public static function page(Builder $places, Builder $partners, ?PublicCatalog $catalog = null): LengthAwarePaginator
    {
        $date = $catalog ? 'published_at' : 'updated_at';
        $keys = (clone $places)->select(['id', $date])->selectRaw('0 AS partner')->toBase()
            ->unionAll((clone $partners)->select(['id', $date])->selectRaw('1 AS partner')->toBase());
        $page = DB::query()->fromSub($keys, 'tourism_rows')
            ->orderByDesc($date)->orderByDesc('id')->orderBy('partner')->paginate($catalog ? 9 : 6);
        $items = $page->getCollection();
        $models = [];
        foreach ([$places, $partners] as $type => $query) {
            $ids = $items->where('partner', $type)->pluck('id')->all();
            if ($ids === []) {
                continue;
            }
            $records = (clone $query)->whereKey($ids);
            $models[$type] = ($catalog ? $catalog->withRatings($records) : $records)->get()->keyBy('id');
        }

        return $page->setCollection($items->map(fn ($row) => $models[$row->partner][$row->id] ?? null)->filter()->values());
    }
}
