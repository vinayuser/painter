<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'group_number', 'customer_id', 'products_total', 'delivery_total', 'grand_total',
    'payment_method', 'payment_status', 'order_status', 'shipping_address', 'shipping_phone', 'notes',
])]
class OrderGroup extends Model
{
    protected function casts(): array
    {
        return [
            'products_total' => 'decimal:2',
            'delivery_total' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
            'order_status' => OrderStatus::class,
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->orderBy('sub_order_index');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function amountToCollect(): float
    {
        return (float) $this->orders
            ->filter(fn (Order $order) => $order->order_status !== OrderStatus::Cancelled)
            ->sum(fn (Order $order) => $order->amountToCollect());
    }

    /**
     * Recompute parent status from non-cancelled children (or all cancelled → cancelled).
     */
    public function syncStatusFromChildren(): void
    {
        $this->loadMissing('orders');
        $children = $this->orders;

        if ($children->isEmpty()) {
            return;
        }

        $active = $children->filter(fn (Order $o) => $o->order_status !== OrderStatus::Cancelled);

        if ($active->isEmpty()) {
            $this->update(['order_status' => OrderStatus::Cancelled]);

            return;
        }

        if ($active->every(fn (Order $o) => $o->order_status === OrderStatus::Delivered)) {
            $this->update(['order_status' => OrderStatus::Delivered]);

            return;
        }

        if ($active->contains(fn (Order $o) => $o->order_status === OrderStatus::OutForDelivery)) {
            $this->update(['order_status' => OrderStatus::OutForDelivery]);

            return;
        }

        if ($active->contains(fn (Order $o) => $o->order_status === OrderStatus::Assigned)) {
            $this->update(['order_status' => OrderStatus::Assigned]);

            return;
        }

        if ($active->every(fn (Order $o) => in_array($o->order_status, [OrderStatus::Packed, OrderStatus::Assigned, OrderStatus::OutForDelivery, OrderStatus::Delivered], true))) {
            $this->update(['order_status' => OrderStatus::Packed]);

            return;
        }

        $this->update(['order_status' => OrderStatus::Pending]);
    }

    public function recalculateTotals(): void
    {
        $this->loadMissing('orders');
        $active = $this->orders->filter(fn (Order $o) => $o->order_status !== OrderStatus::Cancelled);

        $products = (float) $active->sum('total_amount');
        $delivery = (float) $active->sum('delivery_charge');

        $this->update([
            'products_total' => $products,
            'delivery_total' => $delivery,
            'grand_total' => round($products + $delivery, 2),
        ]);
    }
}
