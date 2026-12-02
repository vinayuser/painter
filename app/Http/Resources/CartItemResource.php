<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'cart_item_id' => $this->id,
            'product_id' => $this->product_id,
            'quantity' => $this->quantity,
            'variant_id' => $this->variant_id,
            'unit_price' => (float) $this->unitPrice(),
            'variant' => new ProductVariantResource($this->whenLoaded('variant')),
            'product' => $this->when(
                $this->relationLoaded('product') && $this->product,
                fn () => new ProductResource($this->product)
            ),
            'subtotal' => $this->when(
                $this->relationLoaded('product') && $this->product,
                fn () => (float) ($this->unitPrice() * $this->quantity)
            ),
        ];
    }
}
