<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;

class ProductVariantService
{
    /**
     * @param  list<array<string, mixed>>  $rows
     */
    public function sync(Product $product, array $rows): void
    {
        $keptIds = [];

        foreach (array_values($rows) as $index => $row) {
            $data = [
                'pack_size' => $row['pack_size'],
                'unit' => $row['unit'],
                'price' => $row['price'],
                'stock_quantity' => $row['stock_quantity'],
                'weight_kg' => ($row['weight_kg'] ?? null) !== '' ? ($row['weight_kg'] ?? null) : null,
                'is_default' => $index === 0,
                'sort_order' => $index,
            ];

            $variant = null;
            if (! empty($row['id'])) {
                $variant = $product->variants()->whereKey($row['id'])->first();
            }

            if ($variant) {
                $variant->update($data);
            } else {
                $variant = $product->variants()->create($data);
            }

            $keptIds[] = $variant->id;
        }

        $product->variants()->whereNotIn('id', $keptIds)->delete();

        $this->mirrorDefaultOntoProduct($product);
    }

    public function mirrorDefaultOntoProduct(Product $product): void
    {
        $default = $product->variants()->orderByDesc('is_default')->orderBy('sort_order')->first();

        if (! $default instanceof ProductVariant) {
            return;
        }

        $product->update([
            'price' => $default->price,
            'stock_quantity' => (int) $product->variants()->sum('stock_quantity'),
            'pack_size' => $default->pack_size,
            'unit' => $default->unit,
            'weight_kg' => $default->weight_kg,
        ]);
    }
}
