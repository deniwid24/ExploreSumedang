<?php

namespace App\Http;

use App\Models\Category;
use App\Models\Destination;
use App\Models\Umkm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PublicCatalog
{
    public const LODGING = 'penginapan';

    public const BUSINESSES = [
        'kuliner' => 'Kuliner',
        'oleh-oleh' => 'Oleh-Oleh',
        'kerajinan' => 'Kerajinan',
    ];

    /** @return Builder<Destination> */
    public function destinations(bool $includeLodging = false): Builder
    {
        return Destination::query()->publiclyVisible()->with(['category', 'images'])
            ->when(! $includeLodging, fn (Builder $records) => $records->whereDoesntHave('category', self::lodgingCategories(...)))
            ->when(! app()->environment(['local', 'testing']), fn (Builder $records) => $records->where('slug', 'not like', 'demo-%'));
    }

    /** @return Builder<Umkm> */
    public function businesses(bool $includeLodging = false): Builder
    {
        return Umkm::query()->publiclyVisible()->with(['category', 'images'])
            ->when(! $includeLodging, fn (Builder $records) => $records->whereDoesntHave('category', self::lodgingCategories(...)))
            ->when(! app()->environment(['local', 'testing']), fn (Builder $records) => $records->where('slug', 'not like', 'demo-umkm-%'));
    }

    /** @param Builder<Category> $categories */
    public static function lodgingCategories(Builder $categories): Builder
    {
        return $categories->where(fn (Builder $category) => $category
            ->where('slug', self::LODGING)->orWhereRaw('lower(trim(name)) = ?', [self::LODGING]));
    }

    /** @return list<array{key: string, label: string, href: ?string, publishedCount: ?int}> */
    public function categories(bool $withCounts = false): array
    {
        $activeIds = Category::query()->where('type', 'umkm')->where('is_active', true)
            ->whereNot(self::lodgingCategories(...))
            ->whereIn('slug', array_keys(self::BUSINESSES))->pluck('id', 'slug');
        $businessCounts = $withCounts && $activeIds->isNotEmpty()
            ? $this->businesses()->whereIn('category_id', $activeIds->values())->toBase()
                ->selectRaw('category_id, count(*) as published_count')->groupBy('category_id')->pluck('published_count', 'category_id')
            : collect();
        $categories = [[
            'key' => 'wisata',
            'label' => 'Wisata',
            'href' => route('wisata.index'),
            'publishedCount' => $withCounts ? $this->destinations()->count() : null,
        ]];

        foreach (self::BUSINESSES as $slug => $label) {
            $categoryId = $activeIds->get($slug);
            $categories[] = [
                'key' => $slug,
                'label' => $label,
                'href' => $categoryId !== null ? route('umkm.index', ['category' => $slug]) : null,
                'publishedCount' => $withCounts && $categoryId !== null ? (int) $businessCounts->get($categoryId, 0) : null,
            ];
        }

        return $categories;
    }

    /** @return Collection<int, array<string, mixed>> */
    public function recommendations(string $query = ''): Collection
    {
        $destinations = $this->destinations();
        $businesses = $this->businesses()->whereHas('category', fn (Builder $category) => $category->whereIn('slug', array_keys(self::BUSINESSES)));

        if ($query !== '') {
            $literalName = '%'.strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $destinations->whereRaw("name LIKE ? ESCAPE '!'", [$literalName]);
            $businesses->whereRaw("name LIKE ? ESCAPE '!'", [$literalName]);
        }

        return collect($this->withRatings($destinations)->latest('published_at')->latest('id')->limit(3)->get()->all())
            ->concat($this->withRatings($businesses)->latest('published_at')->latest('id')->limit(3)->get())
            ->map($this->card(...));
    }

    /** @template T of Destination|Umkm
     * @param  Builder<T>  $records
     * @return Builder<T>
     */
    public function withRatings(Builder $records): Builder
    {
        return $records->withAvg('approvedReviews as approved_rating', 'rating')->withCount('approvedReviews');
    }

    /** @return array<string, mixed> */
    public function card(Destination|Umkm $record): array
    {
        $destination = $record instanceof Destination;
        $cover = $record->images->first(fn ($image) => $image->public_url !== null);
        $price = $destination ? $record->ticket_price : null;

        return [
            'objectType' => $destination ? 'destination' : 'umkm',
            'objectId' => $record->getKey(),
            'title' => $record->name,
            'detailUrl' => route($destination ? 'wisata.show' : 'umkm.show', $record->slug),
            'category' => $record->category->name,
            'categoryKey' => $destination ? 'wisata' : $record->category->slug,
            'location' => $record->district,
            'address' => $record->address,
            'summary' => $record->summary,
            'image' => $cover ? ['url' => $cover->public_url, 'alt' => $cover->alt_text ?? ''] : null,
            'badge' => $record->is_demo ? 'Data demo' : null,
            'price' => self::ticketPrice($price),
            'rating' => $record->approved_rating === null ? null : (float) $record->approved_rating,
            'reviewCount' => (int) $record->approved_reviews_count,
            'whatsappUrl' => $destination ? null : $record->whatsapp_url,
            'mapsUrl' => $destination ? null : $record->maps_url,
        ];
    }

    public static function ticketPrice(?string $price): ?string
    {
        return match (true) {
            $price === null => null,
            (float) $price === 0.0 => 'Gratis',
            default => 'Rp '.number_format((float) $price, str_ends_with($price, '.00') ? 0 : 2, ',', '.'),
        };
    }
}
