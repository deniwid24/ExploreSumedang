<?php

namespace App\Http;

use App\Models\Category;
use App\Models\Destination;
use App\Models\PartnerApplication;
use App\Models\Umkm;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final class AdminReport
{
    /** @param array{from?: ?string, to?: ?string, category?: ?int} $filters
     * @return array{period: string, category: string, sections: array<string, array<string, int>>}
     */
    public function summarize(array $filters): array
    {
        $from = $filters['from'] ?? null;
        $to = $filters['to'] ?? null;
        $category = isset($filters['category']) ? Category::query()->findOrFail($filters['category']) : null;
        $catalogStatuses = AdminCatalog::STATUSES;
        $applicationStatuses = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];
        $destinations = $this->filter(Destination::query(), $from, $to, $category);
        $businesses = $this->filter(Umkm::query(), $from, $to, $category);
        $applications = $this->filter(PartnerApplication::query(), $from, $to, $category);
        $accounts = $this->filter(User::query(), $from, $to, null);

        return [
            'period' => ($from ?? 'Awal data').' – '.($to ?? 'Akhir data'),
            'category' => $category?->name ?? 'Semua kategori',
            'sections' => [
                'Wisata' => $this->counts($destinations, $catalogStatuses),
                'UMKM' => $this->counts($businesses, $catalogStatuses),
                'Pengajuan mitra' => $this->counts($applications, $applicationStatuses),
                'Akun (seluruh kategori)' => [
                    'User' => (clone $accounts)->where('role', 'user')->count(),
                    'Mitra dengan akses aktif' => (clone $accounts)->where('role', 'mitra')->whereNull('partner_suspended_at')->count(),
                    'Mitra ditangguhkan' => (clone $accounts)->where('role', 'mitra')->whereNotNull('partner_suspended_at')->count(),
                ],
                'Kategori wisata' => $this->categoryCounts($destinations),
                'Kategori UMKM' => $this->categoryCounts($businesses),
                'Kategori pengajuan mitra' => $this->categoryCounts($applications),
            ],
        ];
    }

    private function filter(Builder $query, ?string $from, ?string $to, ?Category $category): Builder
    {
        return $query
            ->when($from, fn (Builder $filtered, string $date) => $filtered->where('created_at', '>=', $date.' 00:00:00'))
            ->when($to, fn (Builder $filtered, string $date) => $filtered->where('created_at', '<', CarbonImmutable::parse($date)->startOfDay()->addDay()))
            ->when($category, fn (Builder $filtered, Category $value) => $filtered->where('category_id', $value->getKey()));
    }

    /** @param array<string, string> $labels
     * @return array<string, int>
     */
    private function counts(Builder $query, array $labels): array
    {
        $groups = (clone $query)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $counts = ['Total' => (int) $groups->sum()];
        foreach ($labels as $status => $label) {
            $counts[$label] = (int) $groups->get($status, 0);
        }

        if (($other = $counts['Total'] - array_sum(array_slice($counts, 1))) > 0) {
            $counts['Status lain'] = $other;
        }

        return $counts;
    }

    /** @return array<string, int> */
    private function categoryCounts(Builder $query): array
    {
        $groups = (clone $query)->selectRaw('category_id, count(*) as total')->groupBy('category_id')
            ->orderByDesc('total')->orderBy('category_id')->limit(10)->pluck('total', 'category_id');
        $labels = Category::query()->whereKey($groups->keys()->filter()->all())->get(['id', 'name', 'slug'])->keyBy('id');
        $counts = [];

        foreach ($groups as $id => $total) {
            $category = $labels->get($id);
            $label = $category === null ? 'Tanpa kategori' : $category->name.' ('.$category->slug.')';
            $counts[$label] = ($counts[$label] ?? 0) + (int) $total;
        }

        if (($other = $query->count() - array_sum($counts)) > 0) {
            $counts['Kategori lainnya'] = $other;
        }

        return $counts ?: ['Belum ada entri' => 0];
    }
}
