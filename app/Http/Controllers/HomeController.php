<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Destination;
use App\Models\Umkm;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HomeController extends Controller
{
    private const CARDS = [
        ['name' => 'PNSEAFOOD', 'district' => 'Tanjungsari', 'kind' => 'umkm', 'photo' => 'pnseafood'],
        ['name' => 'Nabawadatala', 'district' => 'Citengah', 'kind' => 'destination', 'photo' => 'nabawadatala'],
        ['name' => 'Tahu Asli Oen', 'district' => 'Kota Sumedang', 'kind' => 'umkm', 'photo' => 'tahu-asli-oen'],
        ['name' => 'Anyaman Cikeruh', 'district' => 'Jatinangor', 'kind' => 'umkm', 'photo' => 'anyaman-cikeruh'],
        ['name' => 'Kampung Toga', 'district' => 'Sumedang Selatan', 'kind' => 'destination', 'photo' => 'kampung-toga'],
        ['name' => 'Kopi Geulis', 'district' => 'Manglayang', 'kind' => 'umkm', 'photo' => 'kopi-geulis'],
    ];

    public function __invoke(): View
    {
        $tourism = Destination::query()->publiclyVisible()->with(['category', 'images'])
            ->latest('published_at')->latest('id');
        $business = Umkm::query()->publiclyVisible()->with(['category', 'images'])
            ->latest('published_at')->latest('id');

        $destinations = (clone $tourism)->limit(3)->get();
        $businesses = (clone $business)->limit(4)->get();
        $referenceDestinations = $tourism->whereIn('name', array_column(array_filter(self::CARDS, fn (array $card): bool => $card['kind'] === 'destination'), 'name'))->get();
        $referenceBusinesses = $business->whereIn('name', array_column(array_filter(self::CARDS, fn (array $card): bool => $card['kind'] === 'umkm'), 'name'))->get();

        $featured = [
            'destination' => $referenceDestinations->groupBy(fn (Destination $record): string => Str::lower($record->name)),
            'umkm' => $referenceBusinesses->groupBy(fn (Umkm $record): string => Str::lower($record->name)),
        ];

        $cards = collect(self::CARDS)->map(function (array $slot) use ($featured): array {
            $matches = $featured[$slot['kind']]->get(Str::lower($slot['name']))
                ?->filter(fn (Destination|Umkm $record): bool => Str::lower($record->district) === Str::lower($slot['district']));

            return [
                'record' => $matches?->first(),
                'photo' => $matches?->count() === 1 ? $slot['photo'] : null,
            ];
        });

        $used = $cards->pluck('record')->filter();
        $fallbacks = [
            'destination' => $destinations->reject(fn (Destination $record): bool => $used->contains(fn ($selected): bool => $selected->is($record)))->values(),
            'umkm' => $businesses->reject(fn (Umkm $record): bool => $used->contains(fn ($selected): bool => $selected->is($record)))->values(),
        ];

        foreach (self::CARDS as $index => $slot) {
            if ($cards[$index]['record'] === null) {
                $cards[$index] = ['record' => $fallbacks[$slot['kind']]->shift(), 'photo' => null];
            }
        }

        $remainingDestinations = $fallbacks['destination'];
        $remainingBusinesses = $fallbacks['umkm'];

        foreach ($cards as $index => $card) {
            if ($card['record'] === null) {
                $cards[$index] = ['record' => $remainingDestinations->shift() ?? $remainingBusinesses->shift(), 'photo' => null];
            }
        }

        return view('home', [
            'destinations' => $destinations,
            'cards' => $cards,
            'categories' => Category::query()->where('is_active', true)
                ->whereIn('type', ['destination', 'umkm'])->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }
}
