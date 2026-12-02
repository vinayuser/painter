<?php

namespace App\Http\Resources;

use App\Services\CommissionService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $this->resource->loadMissing(['category', 'grade', 'variants']);

        $categoryType = $this->category?->category_type;
        $commissionPercent = app(CommissionService::class)->percentFor(
            $categoryType,
            $this->grade_id
        );

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'price' => (float) $this->price,
            'stock_quantity' => $this->stock_quantity,
            'pack_size' => (float) $this->pack_size,
            'unit' => $this->unit?->value,
            'unit_label' => $this->unit?->shortLabel(),
            'quantity_label' => $this->quantity_label,
            'weight_kg' => $this->weight_kg !== null ? (float) $this->weight_kg : null,
            'starting_price' => (float) ($this->variants->min('price') ?? $this->price),
            'variants' => ProductVariantResource::collection($this->variants),
            'is_active' => $this->is_active,
            'is_featured' => (bool) $this->is_featured,
            'grade_id' => $this->grade_id,
            'grade' => $this->when(
                $this->relationLoaded('grade') && $this->grade,
                fn () => [
                    'id' => $this->grade->id,
                    'name' => $this->grade->name,
                    'slug' => $this->grade->slug,
                ]
            ),
            'category_type' => $categoryType?->value,
            'category_type_label' => $categoryType?->shortLabel(),
            'commission_percent' => $commissionPercent,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'vendor' => new VendorSummaryResource($this->whenLoaded('vendor')),
            'images' => ProductImageResource::collection($this->whenLoaded('images')),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
