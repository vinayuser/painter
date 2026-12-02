<?php

namespace App\Models;

use App\Enums\CategoryType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['category_type', 'grade_id', 'commission_percent'])]
class CategoryCommissionRate extends Model
{
    protected function casts(): array
    {
        return [
            'category_type' => CategoryType::class,
            'commission_percent' => 'decimal:2',
        ];
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }
}
