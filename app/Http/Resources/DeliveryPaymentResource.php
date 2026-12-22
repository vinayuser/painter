<?php

namespace App\Http\Resources;

use App\Services\DeliveryPaymentService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeliveryPaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'order_id' => $this->id,
            'order_number' => $this->order_number,
            'order_group_id' => $this->order_group_id,
            'group_number' => $this->relationLoaded('group') ? $this->group?->group_number : null,
            'payment_method' => $this->payment_method?->value,
            'payment_status' => $this->payment_status?->value,
            'products_amount' => (float) $this->total_amount,
            'delivery_charge' => (float) $this->delivery_charge,
            'grand_total' => $this->grandTotal(),
            'cash_collected' => DeliveryPaymentService::cashCollected($this->resource),
            'collection_breakdown' => $this->collectionBreakdown(),
            'online_prepaid_amount' => $this->payment_method?->value === 'online' && $this->payment_status?->value === 'paid'
                ? (float) $this->total_amount
                : 0.0,
            'customer' => $this->whenLoaded('customer', fn () => $this->customer ? [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
                'phone' => $this->customer->phone,
            ] : null),
            'vendor' => $this->whenLoaded('vendor', fn () => $this->vendor ? [
                'id' => $this->vendor->id,
                'name' => $this->vendor->business_name ?: $this->vendor->name,
            ] : null),
            'shipping_address' => $this->shipping_address,
            'delivered_at' => $this->delivered_at?->toISOString(),
            'delivered_at_ist' => $this->delivered_at
                ? $this->delivered_at->copy()->timezone(DeliveryPaymentService::TIMEZONE)->format('d M Y, h:i A')
                : null,
            'delivered_date' => $this->delivered_at
                ? $this->delivered_at->copy()->timezone(DeliveryPaymentService::TIMEZONE)->toDateString()
                : null,
        ];
    }
}
