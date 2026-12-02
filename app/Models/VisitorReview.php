<?php

namespace App\Models;

use Database\Factories\VisitorReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['display_name', 'rating', 'body'])]
class VisitorReview extends Model
{
    /** @use HasFactory<VisitorReviewFactory> */
    use HasFactory;

    public const STATUSES = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];

    public const TARGETS = ['wisata' => 'Wisata', 'umkm' => 'UMKM'];

    public const REJECTION_BASES = [
        'spam' => 'Spam atau pengiriman berulang',
        'off_topic' => 'Tidak terkait pengalaman pada target',
        'privacy' => 'Memuat informasi pribadi',
        'abuse' => 'Pelecehan atau ancaman',
    ];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return ['rating' => 'integer', 'reviewed_at' => 'datetime'];
    }

    /** @return BelongsTo<Destination, $this> */
    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class)->withTrashed();
    }

    /** @return BelongsTo<Umkm, $this> */
    public function umkm(): BelongsTo
    {
        return $this->belongsTo(Umkm::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** @param Builder<VisitorReview> $query
     * @return Builder<VisitorReview>
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved')->whereBetween('rating', [1, 5]);
    }

    public function displayLabel(): string
    {
        return $this->display_name ?? 'Pengunjung';
    }
}
