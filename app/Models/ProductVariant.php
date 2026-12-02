<?php

namespace App\Models;

use App\Enums\ProductUnit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'product_id', 'pack_size', 'unit', 'price', 'stock_quantity', 'weight_kg', 'is_default', 'sort_order',
])]
class ProductVariant extends Model
{
    protected function casts(): array
    {
        return [
            'pack_size' => 'decimal:2',
            'unit' => ProductUnit::class,
            'price' => 'decimal:2',
            'stock_quantity' => 'integer',
            'weight_kg' => 'decimal:3',
            'is_default' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getLabelAttribute(): string
    {
        $size = rtrim(rtrim((string) $this->pack_size, '0'), '.') ?: '0';

        return trim($size.' '.($this->unit?->shortLabel() ?? ''));
    }
}
