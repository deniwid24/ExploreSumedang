<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['label', 'prompt', 'icon', 'sort_order', 'is_active'])]
class BinoQuickPrompt extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
