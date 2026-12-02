<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderGroup;
use App\Models\Payment;
use Razorpay\Api\Api;

class RazorpayService
{
    protected Api $api;

    public function __construct()
    {
        $this->api = new Api(
            config('services.razorpay.key'),
            config('services.razorpay.secret')
        );
    }

    /**
     * Charge products total for the whole group (delivery remains cash on delivery per sub-order).
     */
    public function createOrderForGroup(OrderGroup $group): array
    {
        $group->loadMissing('orders');
        $amount = (float) $group->products_total;
        $firstOrder = $group->orders->first();

        if (! $firstOrder) {
            throw new \RuntimeException('Order group has no sub-orders.');
        }

        if ($amount <= 0) {
            throw new \RuntimeException('Nothing to pay online for this order.');
        }

        $razorpayOrder = $this->api->order->create([
            'receipt' => $group->group_number,
            'amount' => (int) round($amount * 100),
            'currency' => 'INR',
            'notes' => [
                'order_group_id' => $group->id,
                'customer_id' => $group->customer_id,
            ],
        ]);

        Payment::query()->updateOrCreate(
            ['order_group_id' => $group->id],
            [
                'order_id' => $firstOrder->id,
                'customer_id' => $group->customer_id,
                'razorpay_order_id' => $razorpayOrder['id'],
                'amount' => $amount,
                'currency' => 'INR',
                'status' => PaymentStatus::Pending,
            ]
        );

        return [
            'razorpay_order_id' => $razorpayOrder['id'],
            'amount' => (int) round($amount * 100),
            'currency' => 'INR',
            'key' => config('services.razorpay.key'),
            'order_group_id' => $group->id,
            'group_number' => $group->group_number,
        ];
    }

    /**
     * @deprecated Prefer createOrderForGroup; kept for single-order callers.
     */
    public function createOrder(Order $order): array
    {
        if ($order->order_group_id) {
            $group = $order->group()->with('orders')->firstOrFail();

            return $this->createOrderForGroup($group);
        }

        $amount = (float) $order->total_amount;

        $razorpayOrder = $this->api->order->create([
            'receipt' => $order->order_number,
            'amount' => (int) round($amount * 100),
            'currency' => 'INR',
            'notes' => [
                'order_id' => $order->id,
                'customer_id' => $order->customer_id,
            ],
        ]);

        Payment::query()->updateOrCreate(
            ['order_id' => $order->id],
            [
                'customer_id' => $order->customer_id,
                'razorpay_order_id' => $razorpayOrder['id'],
                'amount' => $amount,
                'currency' => 'INR',
                'status' => PaymentStatus::Pending,
            ]
        );

        return [
            'razorpay_order_id' => $razorpayOrder['id'],
            'amount' => (int) round($amount * 100),
            'currency' => 'INR',
            'key' => config('services.razorpay.key'),
        ];
    }

    public function verifyPayment(array $data): Payment
    {
        $attributes = [
            'razorpay_order_id' => $data['razorpay_order_id'],
            'razorpay_payment_id' => $data['razorpay_payment_id'],
            'razorpay_signature' => $data['razorpay_signature'],
        ];

        $this->api->utility->verifyPaymentSignature($attributes);

        $payment = Payment::query()
            ->where('razorpay_order_id', $data['razorpay_order_id'])
            ->firstOrFail();

        $payment->update([
            'razorpay_payment_id' => $data['razorpay_payment_id'],
            'razorpay_signature' => $data['razorpay_signature'],
            'status' => PaymentStatus::Paid,
            'paid_at' => now(),
        ]);

        if ($payment->order_group_id) {
            $group = OrderGroup::query()->with('orders')->find($payment->order_group_id);
            if ($group) {
                $group->update(['payment_status' => PaymentStatus::Paid]);
                foreach ($group->orders as $order) {
                    $order->update(['payment_status' => PaymentStatus::Paid]);
                }
            }
        } elseif ($payment->order) {
            $payment->order->update(['payment_status' => PaymentStatus::Paid]);
        }

        return $payment->fresh(['order', 'orderGroup.orders.items', 'orderGroup.orders.vendor']);
    }

    public function isConfigured(): bool
    {
        return ! empty(config('services.razorpay.key'))
            && ! empty(config('services.razorpay.secret'));
    }
}
