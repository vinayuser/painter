<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'variant_id' => $this->variant_id,
            'product_name' => $this->product_name,
            'variant_label' => $this->variant_label,
            'unit_price' => (float) $this->unit_price,
            'quantity' => $this->quantity,
            'subtotal' => (float) $this->subtotal,
            'commission_percent' => $this->commission_percent !== null ? (float) $this->commission_percent : null,
            'commission_amount' => $this->commission_amount !== null ? (float) $this->commission_amount : null,
            'vendor_earning' => $this->vendor_earning !== null ? (float) $this->vendor_earning : null,
            'category_type' => $this->category_type?->value,
            'category_type_label' => $this->category_type?->shortLabel(),
            'grade_name' => $this->grade_name,
            'product' => $this->when(
                $this->relationLoaded('product') && $this->product,
                fn () => new ProductResource($this->product)
            ),
        ];
    }
}
