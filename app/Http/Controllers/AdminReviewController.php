<?php

namespace App\Http\Controllers;

use App\Http\AdminCatalog;
use App\Http\Middleware\RequireCurrentSession;
use App\Http\Requests\ModerateVisitorReviewRequest;
use App\Http\VisitorReviews;
use App\Models\User;
use App\Models\VisitorReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminReviewController extends Controller
{
    public function index(Request $request): View
    {
        $search = AdminCatalog::queryText($request, 'q', 150);
        $status = AdminCatalog::queryText($request, 'status', 16);
        $type = AdminCatalog::queryText($request, 'type', 16);
        $rating = VisitorReviews::ratingFilter($request);
        $status = isset(VisitorReview::STATUSES[$status]) ? $status : '';
        $type = isset(VisitorReview::TARGETS[$type]) ? $type : '';

        $query = VisitorReview::query()->with(['destination:id,name,deleted_at', 'umkm:id,name,deleted_at'])
            ->when($status !== '', fn ($reviews) => $reviews->where('status', $status))
            ->when($rating !== '', fn ($reviews) => $reviews->where('rating', $rating));
        if ($type !== '') {
            $query->whereNotNull($type === 'wisata' ? 'destination_id' : 'umkm_id');
        }
        if ($search !== '') {
            VisitorReviews::search($query, $search);
        }

        $filters = ['q' => $search, 'status' => $status, 'type' => $type, 'rating' => $rating];
        $reviews = $query->orderByRaw("case when status = 'pending' then 0 else 1 end")
            ->latest('id')->paginate(12)->appends(array_filter($filters));

        return view('admin.reviews', ['totals' => VisitorReviews::totals(), 'reviews' => $reviews, 'filters' => $filters]);
    }

    public function show(string $review): View
    {
        $record = VisitorReview::query()->with(['destination', 'umkm', 'reviewer:id,name'])->findOrFail($review);

        return view('admin.review-show', ['review' => $record]);
    }

    public function decide(ModerateVisitorReviewRequest $request, string $review, string $decision): RedirectResponse
    {
        DB::transaction(function () use ($request, $review, $decision): void {
            $reviewer = User::query()->lockForUpdate()->findOrFail($request->user('web')->getKey());
            abort_unless($reviewer->role === 'admin'
                && (int) $reviewer->session_revision === (int) $request->session()->get(RequireCurrentSession::KEY, 0), 403);

            $record = VisitorReview::query()->lockForUpdate()->findOrFail($review);
            abort_unless($record->status === 'pending', 409, 'Ulasan sudah diperiksa. Muat ulang halaman untuk melihat hasilnya.');
            $reason = $request->validated('decision_reason');
            if ($decision === 'reject') {
                $reason = VisitorReview::REJECTION_BASES[$request->validated('rejection_basis')].'. '.$reason;
            }
            $record->forceFill([
                'status' => $decision === 'approve' ? 'approved' : 'rejected',
                'reviewed_by' => $reviewer->getKey(),
                'reviewed_at' => now(),
                'decision_reason' => $reason,
            ]);
            abort_unless($record->save(), 503);
        }, 3);

        return to_route('admin.reviews.show', $review)->with('admin_status', 'Keputusan moderasi disimpan.');
    }
}
