<?php

namespace App\Http;

use App\Models\PartnerApplication;
use App\Models\Umkm;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class PartnerReview
{
    public const DECISIONS = ['approve', 'reject', 'suspend'];

    public function __construct(private readonly PartnerRegistration $registration) {}

    /** @param array{reason: string, district?: string, public_address?: string} $details */
    public function decide(User $reviewer, string $applicationId, string $decision, array $details): void
    {
        abort_unless($reviewer->role === 'admin' && in_array($decision, self::DECISIONS, true), 403);
        $applicantId = PartnerApplication::query()->findOrFail($applicationId, ['user_id'])->user_id;

        DB::transaction(function () use ($reviewer, $applicantId, $applicationId, $decision, $details): void {
            $applicant = User::query()->lockForUpdate()->findOrFail($applicantId);
            $application = PartnerApplication::query()->whereBelongsTo($applicant)->lockForUpdate()->findOrFail($applicationId);

            if ($decision === 'suspend') {
                if ($application->status !== PartnerApplication::STATUS_APPROVED || $applicant->role !== 'mitra' || $applicant->isSuspendedPartner()) {
                    $this->fail('Penangguhan hanya berlaku untuk mitra aktif dengan pengajuan yang disetujui.');
                }

                $applicant->forceFill([
                    'partner_suspended_at' => now(),
                    'partner_suspended_by' => $reviewer->getKey(),
                    'partner_suspension_reason' => $details['reason'],
                ]);
                $applicant->revokeSessions();
                abort_unless($applicant->save(), 503);

                return;
            }

            if ($application->status !== PartnerApplication::STATUS_PENDING) {
                $this->fail('Pengajuan sudah diputuskan.');
            }

            if ($decision === 'approve') {
                $this->approve($application, $applicant, $details['district'], $details['public_address']);
            }

            $application->status = $decision === 'approve' ? PartnerApplication::STATUS_APPROVED : PartnerApplication::STATUS_REJECTED;
            $application->reviewed_by = $reviewer->getKey();
            $application->reviewed_at = now();
            $application->decision_reason = $details['reason'];
            abort_unless($application->save(), 503);
        }, 3);
    }

    private function approve(PartnerApplication $application, User $applicant, string $district, string $publicAddress): void
    {
        if ($applicant->role !== 'user' || ! $applicant->hasVerifiedEmail() || $applicant->partner_suspended_at !== null) {
            $this->fail('Persetujuan memerlukan akun calon mitra dengan email terverifikasi.');
        }

        $otherApplication = PartnerApplication::query()->whereBelongsTo($applicant)
            ->where('id', '!=', $application->getKey())
            ->whereIn('status', [PartnerApplication::STATUS_PENDING, PartnerApplication::STATUS_APPROVED])
            ->exists();

        if ($otherApplication || $applicant->umkms()->withTrashed()->exists()) {
            $this->fail('Periksa konflik pengajuan atau kepemilikan sebelum menyetujui akun ini.');
        }

        $category = $this->registration->eligibleCategories()->whereKey($application->category_id)->sharedLock()->first();
        if ($category === null) {
            $this->fail('Kategori pengajuan harus aktif dan termasuk dalam daftar yang diizinkan.');
        }
        if ($category->type !== 'umkm') {
            $this->fail('Penugasan destinasi wisata belum tersedia.');
        }

        $slug = rtrim(mb_substr(Str::slug($application->business_name), 0, 145), '-');
        $business = new Umkm([
            'name' => $application->business_name,
            'slug' => ($slug ?: 'usaha').'-mitra-'.$application->getKey(),
            'category_id' => $category->getKey(),
            'district' => $district,
            'address' => $publicAddress,
            'description' => '',
        ]);
        $business->owner()->associate($applicant);
        abort_unless($business->save(), 503);

        $application->approved_umkm_id = $business->getKey();
        $applicant->role = 'mitra';
        $applicant->revokeSessions();
        abort_unless($applicant->save(), 503);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['decision' => $message]);
    }
}
