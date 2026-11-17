<?php

namespace App\Models;

use App\Models\Concerns\HasPublicImageUrl;
use Database\Factories\DestinationImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['disk', 'path', 'alt_text', 'caption', 'sort_order'])]
class DestinationImage extends Model
{
    /** @use HasFactory<DestinationImageFactory> */
    use HasFactory, HasPublicImageUrl;

    protected $attributes = ['disk' => 'public', 'sort_order' => 0];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    /** @return BelongsTo<Destination, $this> */
    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }
}
