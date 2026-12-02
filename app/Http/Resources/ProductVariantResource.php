<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductVariantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'pack_size' => (float) $this->pack_size,
            'unit' => $this->unit?->value,
            'unit_label' => $this->unit?->shortLabel(),
            'price' => (float) $this->price,
            'stock_quantity' => $this->stock_quantity,
            'weight_kg' => $this->weight_kg !== null ? (float) $this->weight_kg : null,
            'is_default' => (bool) $this->is_default,
        ];
    }
}
