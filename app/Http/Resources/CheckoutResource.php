<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CheckoutResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $vendors = collect($this->resource['vendors'] ?? [])->map(function (array $group) {
            return [
                'vendor_id' => $group['vendor_id'],
                'vendor' => $group['vendor']
                    ? new VendorSummaryResource($group['vendor'])
                    : null,
                'vendor_label' => $group['vendor_label'],
                'items' => CartItemResource::collection($group['items']),
                'item_count' => $group['item_count'],
                'subtotal' => (float) $group['subtotal'],
                'delivery_charge' => (float) $group['delivery_charge'],
                'grand_total' => (float) $group['grand_total'],
                'delivery' => $group['delivery'],
            ];
        })->values();

        return [
            'items' => CartItemResource::collection($this->resource['items']),
            'vendors' => $vendors,
            'vendor_count' => (int) ($this->resource['vendor_count'] ?? $vendors->count()),
            'item_count' => $this->resource['item_count'],
            'subtotal' => (float) $this->resource['subtotal'],
            'total_amount' => (float) $this->resource['total_amount'],
            'delivery_charge' => (float) ($this->resource['delivery_charge'] ?? 0),
            'grand_total' => (float) ($this->resource['grand_total'] ?? $this->resource['total_amount']),
            'delivery' => $this->resource['delivery'] ?? null,
            'vendor' => isset($this->resource['vendor']) && $this->resource['vendor']
                ? new VendorSummaryResource($this->resource['vendor'])
                : null,
            'vendor_label' => $this->resource['vendor_label'] ?? null,
            'addresses' => CustomerAddressResource::collection($this->resource['addresses'] ?? []),
            'default_address' => $this->resource['default_address']
                ? new CustomerAddressResource($this->resource['default_address'])
                : null,
            'requires_login' => (bool) ($this->resource['requires_login'] ?? false),
            'login_message' => $this->resource['login_message'] ?? null,
        ];
    }
}
