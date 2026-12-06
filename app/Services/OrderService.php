<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\VendorPackingStatus;
use App\Models\Order;
use App\Models\OrderGroup;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Repositories\CartRepository;
use App\Repositories\OrderRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    public const PACKING_MINUTES = 30;

    public const DELIVERY_MINUTES = 30;

    public function __construct(
        protected CartRepository $cartRepository,
        protected OrderRepository $orderRepository,
        protected AddressService $addressService,
        protected NotificationService $notifications,
        protected CommissionService $commission,
        protected DeliveryPricingService $deliveryPricing,
    ) {}

    /**
     * Create a parent order group with one sub-order per vendor.
     */
    public function createFromCart(int $customerId, array $data): OrderGroup
    {
        $group = DB::transaction(function () use ($customerId, $data): OrderGroup {
            $cartItems = $this->cartRepository->getUserCart($customerId);

            if ($cartItems->isEmpty()) {
                throw new \RuntimeException('Cart is empty.');
            }

            $paymentMethod = PaymentMethod::from($data['payment_method'] ?? PaymentMethod::Online->value);
            $shipping = $this->addressService->resolveShippingDetails($customerId, $data);
            $now = now();
            $packingDeadline = $now->copy()->addMinutes(self::PACKING_MINUTES);
            $deliveryDeadline = $now->copy()->addMinutes(self::DELIVERY_MINUTES);

            $byVendor = $cartItems->groupBy(fn ($item) => $item->product?->vendor_id ?? 0);
            $groupNumber = 'ORD-'.strtoupper(Str::random(10));

            $productsTotal = 0;
            $deliveryTotal = 0;
            $createdOrders = [];
            $index = 0;

            foreach ($byVendor as $vendorKey => $vendorItems) {
                $index++;
                $built = $this->buildSubOrderLines($vendorItems);
                $deliveryQuote = $this->deliveryPricing->quoteForLines($vendorItems);

                $vendorId = $vendorKey === 0 || $vendorKey === '0' ? null : (int) $vendorKey;
                $productsTotal += $built['total'];
                $deliveryTotal += $deliveryQuote['delivery_charge'];

                $order = $this->orderRepository->create([
                    'order_group_id' => null, // set after group create
                    'sub_order_index' => $index,
                    'order_number' => $groupNumber.'-'.$index,
                    'customer_id' => $customerId,
                    'vendor_id' => $vendorId,
                    'total_amount' => $built['total'],
                    'delivery_charge' => $deliveryQuote['delivery_charge'],
                    'payload_kg' => $deliveryQuote['payload_kg'],
                    'delivery_vehicle' => $deliveryQuote['vehicle_value'],
                    'payment_method' => $paymentMethod,
                    'payment_status' => PaymentStatus::Pending,
                    'order_status' => OrderStatus::Pending,
                    'vendor_packing_status' => VendorPackingStatus::Pending,
                    'packing_deadline_at' => $packingDeadline,
                    'delivery_deadline_at' => $deliveryDeadline,
                    'shipping_address' => $shipping['shipping_address'],
                    'shipping_phone' => $shipping['shipping_phone'],
                    'notes' => $data['notes'] ?? null,
                ]);

                foreach ($built['lines'] as $itemData) {
                    $order->items()->create($itemData);
                    $this->decrementStock($itemData);
                }

                $createdOrders[] = $order;
            }

            $group = OrderGroup::query()->create([
                'group_number' => $groupNumber,
                'customer_id' => $customerId,
                'products_total' => round($productsTotal, 2),
                'delivery_total' => round($deliveryTotal, 2),
                'grand_total' => round($productsTotal + $deliveryTotal, 2),
                'payment_method' => $paymentMethod,
                'payment_status' => PaymentStatus::Pending,
                'order_status' => OrderStatus::Pending,
                'shipping_address' => $shipping['shipping_address'],
                'shipping_phone' => $shipping['shipping_phone'],
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($createdOrders as $order) {
                $order->update(['order_group_id' => $group->id]);
            }

            $this->cartRepository->clearUserCart($customerId);

            return $group->load([
                'orders.items.product.variants',
                'orders.items.variant',
                'orders.vendor',
                'orders.payment',
                'customer',
                'payment',
            ]);
        });

        foreach ($group->orders as $order) {
            $this->notifications->orderPlaced($order->loadMissing(['vendor', 'customer']));
        }

        return $group;
    }

    public function cancelSubOrder(Order $order): Order
    {
        if ($order->order_status === OrderStatus::Cancelled) {
            return $order;
        }

        if ($order->order_status === OrderStatus::Delivered) {
            throw new \RuntimeException('Delivered orders cannot be cancelled.');
        }

        $order->update([
            'order_status' => OrderStatus::Cancelled,
        ]);

        if ($order->order_group_id) {
            $group = $order->group()->with('orders')->first();
            $group?->recalculateTotals();
            $group?->syncStatusFromChildren();
        }

        return $order->fresh(['group', 'items', 'vendor']);
    }

    public function cancelGroup(OrderGroup $group): OrderGroup
    {
        $group->loadMissing('orders');

        foreach ($group->orders as $order) {
            if (in_array($order->order_status, [OrderStatus::Cancelled, OrderStatus::Delivered], true)) {
                continue;
            }
            $order->update(['order_status' => OrderStatus::Cancelled]);
        }

        $group->recalculateTotals();
        $group->syncStatusFromChildren();

        return $group->fresh(['orders.items', 'orders.vendor', 'customer', 'payment']);
    }

    /**
     * Customer cancel: only while every active sub-order is still early
     * (pending / packed / assigned). Blocked once any is out for delivery or delivered.
     */
    public function customerCancelGroup(OrderGroup $group): OrderGroup
    {
        $group->loadMissing('orders');

        if ($group->order_status === OrderStatus::Cancelled) {
            return $group->fresh(['orders.items', 'orders.vendor', 'customer', 'payment']);
        }

        $active = $group->orders->filter(
            fn (Order $order) => $order->order_status !== OrderStatus::Cancelled
        );

        if ($active->isEmpty()) {
            return $group->fresh(['orders.items', 'orders.vendor', 'customer', 'payment']);
        }

        $blocked = $active->first(
            fn (Order $order) => in_array($order->order_status, [
                OrderStatus::OutForDelivery,
                OrderStatus::Delivered,
            ], true)
        );

        if ($blocked) {
            throw new \RuntimeException(
                'This order cannot be cancelled because it is already out for delivery or delivered.'
            );
        }

        $allowed = [
            OrderStatus::Pending,
            OrderStatus::Packed,
            OrderStatus::Assigned,
        ];

        foreach ($active as $order) {
            if (! in_array($order->order_status, $allowed, true)) {
                throw new \RuntimeException(
                    'This order cannot be cancelled at its current stage.'
                );
            }
        }

        return $this->cancelGroup($group);
    }

    /**
     * @param  Collection<int, mixed>  $vendorItems
     * @return array{total: float, lines: list<array<string, mixed>>}
     */
    protected function buildSubOrderLines(Collection $vendorItems): array
    {
        $total = 0;
        $lines = [];

        foreach ($vendorItems as $item) {
            $product = $item->product;

            if (! $product || ! $product->is_active) {
                throw new \RuntimeException("Product {$item->product_id} is unavailable.");
            }

            $variant = $item->variant;
            $unitPrice = $variant ? (float) $variant->price : (float) $product->price;
            $available = $variant ? (int) $variant->stock_quantity : (int) $product->stock_quantity;

            if ($available < $item->quantity) {
                throw new \RuntimeException("Insufficient stock for {$product->name}.");
            }

            $subtotal = round($unitPrice * $item->quantity, 2);
            $total += $subtotal;
            $commission = $this->commission->resolveForProduct($product, $subtotal);

            $lines[] = [
                'product_id' => $product->id,
                'variant_id' => $variant?->id,
                'product_name' => $variant ? $product->name.' ('.$variant->label.')' : $product->name,
                'variant_label' => $variant?->label,
                'unit_price' => $unitPrice,
                'quantity' => $item->quantity,
                'subtotal' => $subtotal,
                'commission_percent' => $commission['commission_percent'],
                'commission_amount' => $commission['commission_amount'],
                'vendor_earning' => $commission['vendor_earning'],
                'category_type' => $commission['category_type'],
                'grade_name' => $commission['grade_name'],
            ];
        }

        return ['total' => round($total, 2), 'lines' => $lines];
    }

    /**
     * @param  array<string, mixed>  $itemData
     */
    protected function decrementStock(array $itemData): void
    {
        if (! empty($itemData['variant_id'])) {
            ProductVariant::query()
                ->where('id', $itemData['variant_id'])
                ->decrement('stock_quantity', $itemData['quantity']);
            $stock = ProductVariant::query()
                ->where('product_id', $itemData['product_id'])
                ->sum('stock_quantity');
            Product::query()->where('id', $itemData['product_id'])->update(['stock_quantity' => $stock]);
        } else {
            Product::query()
                ->where('id', $itemData['product_id'])
                ->decrement('stock_quantity', $itemData['quantity']);
        }
    }
}
