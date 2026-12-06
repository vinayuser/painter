<?php

namespace App\Http\Resources;

use App\Enums\OrderStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderGroupResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $orders = $this->relationLoaded('orders') ? $this->orders : collect();

        return [
            'id' => $this->id,
            'order_number' => $this->group_number,
            'group_number' => $this->group_number,
            'products_total' => (float) $this->products_total,
            'delivery_total' => (float) $this->delivery_total,
            'delivery_charge' => (float) $this->delivery_total,
            'grand_total' => (float) $this->grand_total,
            'amount_to_collect' => $this->amountToCollect(),
            'payment_method' => $this->payment_method?->value,
            'payment_status' => $this->payment_status?->value,
            'order_status' => $this->order_status?->value,
            'shipping_address' => $this->shipping_address,
            'shipping_phone' => $this->shipping_phone,
            'notes' => $this->notes,
            'vendor_count' => $orders->count(),
            'vendors' => $orders->map(function ($order) {
                    return [
                        'sub_order_id' => $order->id,
                        'sub_order_number' => $order->order_number,
                        'sub_order_index' => $order->sub_order_index,
                        'vendor' => $order->relationLoaded('vendor') && $order->vendor
                            ? new VendorSummaryResource($order->vendor)
                            : null,
                        'vendor_label' => $order->vendor?->business_name ?: $order->vendor?->name ?: 'Paint Store',
                        'total_amount' => (float) $order->total_amount,
                        'delivery_charge' => (float) $order->delivery_charge,
                        'grand_total' => $order->grandTotal(),
                        'amount_to_collect' => $order->amountToCollect(),
                        'payload_kg' => $order->payload_kg !== null ? (float) $order->payload_kg : null,
                        'delivery_vehicle' => $order->delivery_vehicle?->value,
                        'delivery_vehicle_label' => $order->delivery_vehicle?->label(),
                        'delivery_note' => $order->delivery_charge > 0
                            ? 'Pay ₹'.number_format((float) $order->delivery_charge, 0).' delivery charge in cash when this vendor order is delivered.'
                            : null,
                        'order_status' => $order->order_status?->value,
                        'is_cancelled' => $order->order_status === OrderStatus::Cancelled,
                        'payment_status' => $order->payment_status?->value,
                        'vendor_packing_status' => $order->vendor_packing_status?->value,
                        'delivery_status' => $order->delivery_status?->value,
                        'items' => OrderItemResource::collection(
                            $order->relationLoaded('items') ? $order->items : collect()
                        ),
                    ];
                })->values(),
            'payment' => new PaymentResource($this->whenLoaded('payment')),
            'customer' => new UserResource($this->whenLoaded('customer')),
            'created_at' => $this->created_at?->toISOString(),
            'created_at_ist' => $this->created_at
                ? $this->created_at->copy()->timezone('Asia/Kolkata')->format('d M Y, h:i A')
                : null,
            // Flat sub-orders for clients that prefer OrderResource shape per vendor.
            'sub_orders' => OrderResource::collection($this->whenLoaded('orders')),
        ];
    }
}
