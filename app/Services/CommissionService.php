<?php

namespace App\Services;

use App\Enums\CategoryType;
use App\Models\CategoryCommissionRate;
use App\Models\Product;
use Illuminate\Support\Collection;

class CommissionService
{
    /** @var array<string, float>|null */
    protected ?array $rateMapCache = null;

    /**
     * @return array{commission_percent: float, commission_amount: float, vendor_earning: float, category_type: string|null, grade_name: string|null}
     */
    public function resolveForProduct(Product $product, float $subtotal): array
    {
        $product->loadMissing(['category', 'grade']);

        $type = $product->category?->category_type;
        $grade = $product->grade;

        if (! $type instanceof CategoryType || ! $grade) {
            throw new \RuntimeException(
                "Product \"{$product->name}\" is missing category type or grade. Configure category type and product grade before checkout."
            );
        }

        $percent = $this->percentFor($type, $grade->id);

        if ($percent === null) {
            throw new \RuntimeException(
                "No commission rate configured for {$type->shortLabel()} + {$grade->name}. Ask admin to set it under Commission rates."
            );
        }

        $commissionAmount = round($subtotal * $percent / 100, 2);
        $vendorEarning = round($subtotal - $commissionAmount, 2);

        return [
            'commission_percent' => $percent,
            'commission_amount' => $commissionAmount,
            'vendor_earning' => $vendorEarning,
            'category_type' => $type->value,
            'grade_name' => $grade->name,
        ];
    }

    public function percentFor(CategoryType|string|null $type, ?int $gradeId): ?float
    {
        if ($type === null || ! $gradeId) {
            return null;
        }

        $typeValue = $type instanceof CategoryType ? $type->value : $type;
        $key = $typeValue.':'.$gradeId;
        $map = $this->rateMap();

        return array_key_exists($key, $map) ? $map[$key] : null;
    }

    /**
     * Map for frontend: "a:1" => 5.00
     *
     * @return array<string, float>
     */
    public function rateMap(): array
    {
        if ($this->rateMapCache !== null) {
            return $this->rateMapCache;
        }

        $this->rateMapCache = CategoryCommissionRate::query()
            ->get()
            ->mapWithKeys(fn (CategoryCommissionRate $rate) => [
                $rate->category_type->value.':'.$rate->grade_id => (float) $rate->commission_percent,
            ])
            ->all();

        return $this->rateMapCache;
    }

    /**
     * Categories keyed by id with their type for JS preview.
     *
     * @return Collection<int, string>
     */
    public function categoryTypeMap(): Collection
    {
        return \App\Models\Category::query()
            ->pluck('category_type', 'id');
    }
}
