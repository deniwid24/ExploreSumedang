<?php

namespace App\Http;

use App\Models\Category;
use App\Models\Destination;
use App\Models\Umkm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final readonly class AdminCatalog
{
    public const STATUSES = ['draft' => 'Draf', 'published' => 'Terbit', 'archived' => 'Arsip'];

    public const DAYS = ['monday' => 'Senin', 'tuesday' => 'Selasa', 'wednesday' => 'Rabu', 'thursday' => 'Kamis', 'friday' => 'Jumat', 'saturday' => 'Sabtu', 'sunday' => 'Minggu'];

    public function __construct(public bool $destination, public ?string $variant = null) {}

    public static function forRequest(Request $request): self
    {
        $destination = $request->routeIs('admin.destinations.*');
        $variant = $request->query('category');

        return new self($destination, ! $destination && is_string($variant) && isset(PublicCatalog::BUSINESSES[$variant]) ? $variant : null);
    }

    public function makeRecord(): Destination|Umkm
    {
        return $this->destination ? new Destination : new Umkm;
    }

    /** @return Builder<Destination>|Builder<Umkm> */
    public function records(): Builder
    {
        return $this->makeRecord()->newQuery()
            ->when($this->variant, fn (Builder $records, string $variant) => $records->whereRelation('category', 'slug', $variant));
    }

    /** @return Builder<Category> */
    public function categories(): Builder
    {
        return Category::query()->where('type', $this->destination ? 'destination' : 'umkm')
            ->when($this->variant, fn (Builder $categories, string $variant) => $categories->where('slug', $variant));
    }

    /** @return array{q: string, status: string, category: string, category_id: string} */
    public function filters(Request $request): array
    {
        $status = self::queryText($request, 'status', 16);
        $category = self::queryText($request, 'category', 150);
        $categoryId = self::queryText($request, 'category_id', 18);

        return [
            'q' => self::queryText($request, 'q', 150),
            'status' => array_key_exists($status, self::STATUSES) ? $status : '',
            'category' => preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $category) ? $category : '',
            'category_id' => ctype_digit($categoryId) ? $categoryId : '',
        ];
    }

    public static function queryText(Request $request, string $key, int $limit): string
    {
        $value = $request->query($key);

        return is_string($value) ? mb_substr(trim($value), 0, $limit) : '';
    }

    public static function literalSearch(string $text): string
    {
        return '%'.strtr($text, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
    }

    /** @return array<string, list<string>> */
    public static function openingHourRules(): array
    {
        $rules = [];
        foreach (array_keys(self::DAYS) as $day) {
            $rules['opening_hours.'.$day] = ['nullable', 'string', 'max:120'];
        }

        return $rules;
    }

    public static function openingHoursText(mixed $hours): ?string
    {
        return match (true) {
            is_string($hours) => $hours,
            is_array($hours) && isset($hours['open'], $hours['close']) && is_string($hours['open']) && is_string($hours['close']) => $hours['open'].'–'.$hours['close'],
            is_array($hours) && array_is_list($hours) && count($hours) === 2 && is_string($hours[0]) && is_string($hours[1]) => implode('–', $hours),
            default => null,
        };
    }

    public function title(): string
    {
        return 'Data '.$this->label();
    }

    public function label(): string
    {
        return $this->destination ? 'Wisata' : (PublicCatalog::BUSINESSES[$this->variant ?? ''] ?? 'UMKM');
    }

    public function route(string $action, array $parameters = []): string
    {
        if ($this->variant !== null) {
            $parameters['category'] = $this->variant;
        }

        return route('admin.'.($this->destination ? 'destinations' : 'umkms').'.'.$action, $parameters);
    }
}
