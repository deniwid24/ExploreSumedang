<?php

namespace App\Http;

use App\Models\Destination;
use App\Models\Umkm;
use App\Models\VisitorReview;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class VisitorReviews
{
    /** @return array{average: ?float, count: int, distribution: array<int, int>} */
    public static function summary(Destination|Umkm|null $target): array
    {
        $counts = $target?->approvedReviews()->selectRaw('rating, count(*) as total')->groupBy('rating')->pluck('total', 'rating');
        $distribution = array_fill_keys(range(5, 1), 0);
        $points = 0;

        foreach ($distribution as $rating => $value) {
            $distribution[$rating] = (int) ($counts[$rating] ?? 0);
            $points += $rating * $distribution[$rating];
        }

        $count = array_sum($distribution);

        return ['average' => $count ? $points / $count : null, 'count' => $count, 'distribution' => $distribution];
    }

    /** @return array{total: int, pending: int, approved: int, rejected: int, average: ?float} */
    public static function totals(): array
    {
        $totals = VisitorReview::query()->selectRaw("
            count(*) as total,
            count(case when status = 'pending' then 1 end) as pending,
            count(case when status = 'approved' then 1 end) as approved,
            count(case when status = 'rejected' then 1 end) as rejected,
            avg(case when status = 'approved' and rating between 1 and 5 then rating end) as average
        ")->first();

        return [
            'total' => (int) $totals->total,
            'pending' => (int) $totals->pending,
            'approved' => (int) $totals->approved,
            'rejected' => (int) $totals->rejected,
            'average' => $totals->average === null ? null : (float) $totals->average,
        ];
    }

    /** @return array<string, mixed> */
    public static function detail(Destination|Umkm $target): array
    {
        $summary = self::summary($target);
        $reviews = $target->approvedReviews()->latest('id')->simplePaginate(
            5, ['id', 'display_name', 'rating', 'body', 'created_at'], 'ulasan',
        )->fragment('ulasan-pengunjung');
        $reviews->through(fn (VisitorReview $review): array => [
            'name' => $review->displayLabel(),
            'initials' => mb_strtoupper(mb_substr($review->displayLabel(), 0, 2)),
            'date' => $review->created_at->format('d/m/Y'),
            'score' => $review->rating,
            'comment' => $review->body,
        ]);

        return [
            'rating' => self::label($summary['average']),
            'reviewCount' => $summary['count'],
            'reviewDistribution' => $summary['distribution'],
            'reviews' => $reviews,
        ];
    }

    public static function label(?float $average): ?string
    {
        return $average === null ? null : number_format($average, 1, ',', '.');
    }

    public static function ratingFilter(Request $request): string
    {
        $rating = AdminCatalog::queryText($request, 'rating', 16);

        return in_array($rating, ['1', '2', '3', '4', '5'], true) ? $rating : '';
    }

    /** @param Builder<VisitorReview> $reviews */
    public static function search(Builder $reviews, string $search): void
    {
        $pattern = AdminCatalog::literalSearch($search);
        $targetName = fn (Builder $query) => $query->whereRaw("name LIKE ? ESCAPE '!'", [$pattern]);
        $reviews->where(fn (Builder $query) => $query
            ->whereRaw("display_name LIKE ? ESCAPE '!'", [$pattern])
            ->orWhereRaw("body LIKE ? ESCAPE '!'", [$pattern])
            ->orWhereHas('destination', $targetName)
            ->orWhereHas('umkm', $targetName));
    }
}
