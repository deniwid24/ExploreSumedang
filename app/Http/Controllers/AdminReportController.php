<?php

namespace App\Http\Controllers;

use App\Http\AdminReport;
use App\Http\Requests\AdminReportRequest;
use App\Models\Category;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportController extends Controller
{
    public function index(AdminReportRequest $request, AdminReport $reports): View
    {
        $filters = $request->validated();

        return view('admin.reports', [
            'report' => $reports->summarize($filters),
            'filters' => $filters,
            'categories' => Category::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function export(AdminReportRequest $request, AdminReport $reports): StreamedResponse
    {
        $report = $reports->summarize($request->validated());

        return response()->streamDownload(function () use ($report): void {
            $output = fopen('php://output', 'wb');
            try {
                fputcsv($output, ['Periode pembuatan', $this->safeCell($report['period'])], escape: '');
                fputcsv($output, ['Kategori', $this->safeCell($report['category'])], escape: '');
                fputcsv($output, ['Kelompok', 'Status', 'Jumlah'], escape: '');
                foreach ($report['sections'] as $section => $counts) {
                    foreach ($counts as $label => $count) {
                        fputcsv($output, [$this->safeCell($section), $this->safeCell($label), $count], escape: '');
                    }
                }
            } finally {
                fclose($output);
            }
        }, 'laporan-exploresumedang.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function safeCell(string $value): string
    {
        $value = preg_replace('/[\x00-\x1f\x7f]/', ' ', $value) ?? '';

        return preg_match('/\A[\p{Z}\p{C}]*[=+@-]/u', $value) === 1 ? "'".$value : $value;
    }
}
