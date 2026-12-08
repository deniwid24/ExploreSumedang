<?php

namespace App\Http;

use App\Models\Destination;
use App\Models\Umkm;
use App\Models\UmkmProduct;
use App\Models\VisitorReview;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final readonly class BinoCatalog
{
    /** @var list<string> */
    private array $redactedKeys;

    public function __construct(private PublicCatalog $public, BinoCredentials $credentials)
    {
        $configuredKey = config('bino.api_key');
        $keys = [is_string($configuredKey) ? trim($configuredKey, ' ') : '', $credentials->runtimeKey() ?? ''];
        $this->redactedKeys = array_values(array_unique(array_filter($keys, static fn (string $key): bool => strlen($key) >= 12)));
    }

    /** @return Builder<Destination> */
    public function destinations(): Builder
    {
        return $this->public->destinations()->where('slug', 'not like', 'demo-%')
            ->whereRelation('category', 'slug', 'not like', 'demo-%');
    }

    /** @return Builder<Umkm> */
    public function businesses(): Builder
    {
        return $this->public->businesses()->where('slug', 'not like', 'demo-umkm-%')
            ->whereRelation('category', fn (Builder $category) => $category->whereIn('slug', array_keys(PublicCatalog::BUSINESSES)));
    }

    /** @return Builder<UmkmProduct> */
    public function products(): Builder
    {
        return UmkmProduct::query()->published()->whereIn('umkm_id', $this->businesses()->select('id'));
    }

    /** @return Collection<string, Destination|Umkm> */
    public function search(BinoQuery $query): Collection
    {
        return $this->records($query, $query->previousIds);
    }

    /** @param list<string> $ids
     * @return list<array<string, mixed>>
     */
    public function cards(BinoQuery $query, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $fresh = $this->records($query, $ids, images: true);

        return collect($ids)->map(fn (string $id) => $fresh->get($id))->filter()->map(function (Destination|Umkm $record): array {
            $card = $this->public->card($record);
            $facts = $this->facts($record);
            $title = trim($this->withoutCredentials($card['title']));

            return [
                'id' => $facts['id'],
                'title' => $title === '' ? 'Nama belum tersedia' : $title,
                'detailUrl' => $card['detailUrl'],
                'category' => $card['category'],
                'location' => $facts['district'],
                'image' => $card['image'],
                'price' => $card['price'],
                'rating' => $card['rating'],
                'reviewCount' => $card['reviewCount'],
                'hours' => $facts['hours'],
                'menu' => $facts['menu'],
            ];
        })->values()->all();
    }

    /** @return array<string, mixed> */
    public function facts(Destination|Umkm $record): array
    {
        $tourism = $record instanceof Destination;

        return [
            'id' => ($tourism ? 'wisata:' : 'umkm:').$record->getKey(),
            'name' => $this->publicText($record->name, 100),
            'category' => $tourism ? 'wisata' : $record->category->slug,
            'district' => $this->publicText($record->district, 60),
            'ticket_rupiah' => $tourism && $record->ticket_price !== null ? (float) $record->ticket_price : null,
            'rating' => $record->approved_rating === null ? null : round((float) $record->approved_rating, 1),
            'approved_reviews' => (int) $record->approved_reviews_count,
            'hours' => $this->hours($record->opening_hours),
            'menu' => $tourism ? [] : $record->products->map(fn (UmkmProduct $item): array => [
                'name' => $this->publicText($item->name, 80),
                'price_rupiah' => $item->price_rupiah,
                'unit' => $this->publicText($item->unit, 24),
            ])->all(),
        ];
    }

    /** @param list<string> $ids
     * @return Collection<string, Destination|Umkm>
     */
    private function records(BinoQuery $query, array $ids, bool $images = false): Collection
    {
        $destinations = $query->category === null || $query->category === 'wisata'
            ? $this->find($this->destinations(), $query, 'wisata', $ids, $images)
            : collect();
        $businesses = $query->category !== 'wisata'
            ? $this->find($this->businesses(), $query, 'umkm', $ids, $images)
            : collect();

        return collect([
            ...$destinations->take(3)->all(), ...$businesses->take(3)->all(),
            ...$destinations->slice(3)->all(), ...$businesses->slice(3)->all(),
        ])->take(6)->keyBy(fn (Destination|Umkm $record): string => ($record instanceof Destination ? 'wisata:' : 'umkm:').$record->getKey());
    }

    /** @param Builder<Destination>|Builder<Umkm> $records
     * @param  list<string>  $ids
     * @return Collection<int, Destination|Umkm>
     */
    private function find(Builder $records, BinoQuery $query, string $type, array $ids, bool $images): Collection
    {
        $tourism = $type === 'wisata';
        $table = $records->getModel()->getTable();
        $columns = ['id', 'category_id', 'name', 'slug', 'district', 'opening_hours'];
        if ($tourism) {
            $columns[] = 'ticket_price';
        }
        if ($ids !== []) {
            $matching = collect($ids)->filter(fn (string $id): bool => str_starts_with($id, $type.':'))
                ->map(fn (string $id): string => substr($id, strlen($type) + 1))->all();
            $records->whereKey($matching);
        }
        if (! $images) {
            $records->without('images');
        }
        if (! $tourism && $query->category !== null) {
            $records->whereRelation('category', 'slug', $query->category);
        }
        if ($query->budget !== null) {
            if ($tourism) {
                $records->whereNotNull('ticket_price')->where('ticket_price', '<=', $query->budget);
            } else {
                $records->whereHas('products', fn (Builder $items) => $this->availableMenu($items, $query));
            }
        }
        if ($query->rating !== null) {
            $foreignKey = $tourism ? 'destination_id' : 'umkm_id';
            $average = VisitorReview::query()->approved()->whereColumn($foreignKey, $table.'.id')->selectRaw('avg(rating)');
            $records->whereRaw('('.$average->toSql().') >= CAST(? AS DECIMAL(5, 2))', [...$average->getBindings(), $query->rating]);
        }
        foreach ($query->terms as $term) {
            $like = AdminCatalog::literalSearch($term);
            $records->where(function (Builder $matches) use ($like, $tourism, $query): void {
                $matches->whereRaw("lower(name) LIKE ? ESCAPE '!'", [$like])
                    ->orWhereRaw("lower(district) LIKE ? ESCAPE '!'", [$like])
                    ->orWhereRaw("lower(address) LIKE ? ESCAPE '!'", [$like])
                    ->orWhereRaw("lower(summary) LIKE ? ESCAPE '!'", [$like])
                    ->orWhereHas('category', fn (Builder $category) => $category->whereRaw("lower(name) LIKE ? ESCAPE '!'", [$like]));
                if (! $tourism) {
                    $matches->orWhereHas('products', fn (Builder $items) => $this->availableMenu($items, $query)
                        ->whereRaw("lower(name) LIKE ? ESCAPE '!'", [$like]));
                }
            });
        }
        if (! $tourism) {
            $records->with(['products' => function ($items) use ($query): void {
                $this->availableMenu($items->getQuery(), $query)
                    ->select(['id', 'umkm_id', 'name', 'price_rupiah', 'unit']);
                foreach ($query->terms as $term) {
                    $items->orderByRaw("case when lower(name) LIKE ? ESCAPE '!' then 0 else 1 end", [AdminCatalog::literalSearch($term)]);
                }
                $items->orderBy('price_rupiah')->orderBy('id')->limit(3);
            }]);
        }

        return $this->public->withRatings($records->select($columns))->latest('published_at')->latest('id')->limit(6)->get();
    }

    /** @param Builder<UmkmProduct> $items
     * @return Builder<UmkmProduct>
     */
    private function availableMenu(Builder $items, BinoQuery $query): Builder
    {
        return $items->published()->where('is_available', true)
            ->when($query->budget !== null, fn (Builder $records) => $records->where('price_rupiah', '<=', $query->budget));
    }

    /** @return array<string, string> */
    private function hours(mixed $schedule): array
    {
        $hours = [];
        foreach (AdminCatalog::DAYS as $day => $label) {
            $value = AdminCatalog::openingHoursText(is_array($schedule) ? ($schedule[$day] ?? null) : null);
            if ($value !== null && preg_match('/\A(?:tutup|(?:[01]?\d|2[0-3])[:.][0-5]\d\s*[–—-]\s*(?:[01]?\d|2[0-3])[:.][0-5]\d)\z/iu', trim($value))) {
                $hours[$label] = $value;
            }
        }

        return $hours;
    }

    private function publicText(?string $value, int $limit): ?string
    {
        $clean = preg_replace(
            '~https?://\S+|\S+@\S+|(?<!\w)\+?\d(?:[ ().-]*\d){7,}~u',
            '',
            $this->withoutCredentials(strip_tags($value ?? '')),
        );
        $text = preg_replace('/\s+/u', ' ', trim($clean ?? ''));

        return $text === '' ? null : mb_substr($text, 0, $limit);
    }

    private function withoutCredentials(string $value): string
    {
        $value = str_replace($this->redactedKeys, '', $value);

        return preg_replace('~AIza[A-Za-z0-9_-]{35}|base64:[A-Za-z0-9+/]{43}=~', '', $value) ?? '';
    }
}
