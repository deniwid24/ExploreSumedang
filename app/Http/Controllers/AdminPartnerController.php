<?php

namespace App\Http\Controllers;

use App\Http\AdminCatalog;
use App\Http\PartnerRegistration;
use App\Http\PartnerReview;
use App\Http\Requests\ReviewPartnerApplicationRequest;
use App\Models\Category;
use App\Models\PartnerApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminPartnerController extends Controller
{
    public function index(Request $request): View
    {
        $search = AdminCatalog::queryText($request, 'q', 150);
        $category = AdminCatalog::queryText($request, 'category', 18);
        $email = AdminCatalog::queryText($request, 'email_status', 20);
        $status = AdminCatalog::queryText($request, 'status', 20);
        $status = in_array($status, ['pending', 'approved', 'rejected', 'suspended', 'all'], true) ? $status : 'pending';
        $query = PartnerApplication::query()->with([
            'user:id,name,role,email_verified_at,partner_suspended_at',
            'category:id,name,type',
        ]);

        if ($search !== '') {
            $pattern = AdminCatalog::literalSearch($search);
            $query->where(fn (Builder $applications) => $applications
                ->whereRaw("business_name LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereHas('user', fn (Builder $users) => $users->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])));
        }
        if ($status === 'suspended') {
            $query->where('status', PartnerApplication::STATUS_APPROVED)
                ->whereHas('user', fn (Builder $users) => $users->where('role', 'mitra')->whereNotNull('partner_suspended_at'));
        } elseif ($status !== 'all') {
            $query->where('status', $status);
            if ($status === 'approved') {
                $query->whereHas('user', fn (Builder $users) => $users->whereNull('partner_suspended_at'));
            }
        }
        if (ctype_digit($category)) {
            $query->where('category_id', $category);
        }
        if (in_array($email, ['verified', 'unverified'], true)) {
            $query->whereHas('user', fn (Builder $users) => $email === 'verified'
                ? $users->whereNotNull('email_verified_at')
                : $users->whereNull('email_verified_at'));
        }

        return view('admin.partners-index', [
            'applications' => $query->latest('created_at')->latest('id')->paginate(6)
                ->appends(['q' => $search, 'category' => $category, 'email_status' => $email, 'status' => $status]),
            'categories' => Category::query()->orderBy('name')->pluck('name', 'id'),
            'search' => $search, 'category' => $category, 'emailStatus' => $email, 'status' => $status,
            'pending' => PartnerApplication::query()->where('status', PartnerApplication::STATUS_PENDING)->count(),
            'active' => User::query()->where('role', 'mitra')->whereNull('partner_suspended_at')->count(),
            'verified' => PartnerApplication::query()->whereHas('user', fn (Builder $users) => $users->whereNotNull('email_verified_at'))->count(),
            'suspended' => User::query()->where('role', 'mitra')->whereNotNull('partner_suspended_at')->count(),
        ]);
    }

    public function show(string $application, PartnerRegistration $registration): View
    {
        $record = PartnerApplication::query()->with([
            'user:id,name,email,role,email_verified_at,partner_suspended_at,partner_suspended_by,partner_suspension_reason',
            'category:id,name,type', 'reviewer:id,name', 'approvedUmkm:id,name,slug,status,deleted_at',
        ])->findOrFail($application);

        return view('admin.partners-show', [
            'application' => $record,
            'canApprove' => $record->status === PartnerApplication::STATUS_PENDING
                && $record->user?->role === 'user' && $record->user->hasVerifiedEmail()
                && $registration->eligibleCategories()->whereKey($record->category_id)->where('type', 'umkm')->exists(),
        ]);
    }

    public function decide(ReviewPartnerApplicationRequest $request, string $application, string $decision, PartnerReview $review): RedirectResponse
    {
        try {
            $review->decide($request->user('web'), $application, $decision, $request->validated());
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route('admin.partners.show', $application));
        }

        return to_route('admin.partners.show', $application)->with('admin_status', match ($decision) {
            'approve' => 'Pengajuan disetujui. Usaha baru disimpan sebagai draf.',
            'reject' => 'Pengajuan ditolak dan keputusan dicatat.',
            'suspend' => 'Akses operasional mitra ditangguhkan.',
        });
    }
}
