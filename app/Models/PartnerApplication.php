<?php

namespace App\Models;

use Database\Factories\PartnerApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['owner_whatsapp', 'business_name', 'category_id', 'business_address'])]
#[Hidden(['owner_whatsapp', 'business_name', 'business_address'])]
class PartnerApplication extends Model
{
    /** @use HasFactory<PartnerApplicationFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    protected $attributes = ['status' => self::STATUS_PENDING];

    protected function casts(): array
    {
        return ['terms_accepted_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
