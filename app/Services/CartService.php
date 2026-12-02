<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use App\Repositories\AddressRepository;
use App\Repositories\CartRepository;
use Illuminate\Database\Eloquent\Collection;

class CartService
{
    public function __construct(
        protected CartRepository $cartRepository,
        protected AddressRepository $addressRepository,
        protected DeliveryPricingService $deliveryPricing,
    ) {}

    public function addItem(int $userId, int $productId, int $quantity, bool $replace = false, ?int $variantId = null): CartItem
    {
        $product = Product::query()->with(['vendor', 'variants'])->find($productId);

        if (! $product || ! $product->is_active) {
            throw new \RuntimeException('Product is unavailable.');
        }

        $variantId = $this->resolveVariantId($product, $variantId);
        $variant = $variantId ? $product->variants->firstWhere('id', $variantId) : null;

        if ($variant && $variant->stock_quantity < $quantity) {
            throw new \RuntimeException("Insufficient stock for {$product->name} ({$variant->label}).");
        }

        $existing = $this->cartRepository->findUserItem($userId, $productId, $variantId);

        if ($existing) {
            $existing->update(['quantity' => $existing->quantity + $quantity]);

            return $existing->fresh(['product.images', 'product.vendor', 'variant']);
        }

        // Multi-vendor cart is allowed. Optional replace=true still clears the cart first.
        if ($replace) {
            $this->cartRepository->clearUserCart($userId);
        }

        return $this->cartRepository->create([
            'user_id' => $userId,
            'product_id' => $productId,
            'variant_id' => $variantId,
            'quantity' => $quantity,
        ])->load(['product.images', 'product.vendor', 'variant']);
    }

    public function increment(int $userId, int $productId, ?int $variantId = null): CartItem
    {
        $item = $this->findCartLine($userId, $productId, $variantId);

        if (! $item) {
            throw new \RuntimeException('Cart item not found.');
        }

        $item->update(['quantity' => $item->quantity + 1]);

        return $item->fresh(['product.images', 'product.vendor', 'variant']);
    }

    public function decrement(int $userId, int $productId, ?int $variantId = null): ?CartItem
    {
        $item = $this->findCartLine($userId, $productId, $variantId);

        if (! $item) {
            throw new \RuntimeException('Cart item not found.');
        }

        if ($item->quantity <= 1) {
            $item->delete();

            return null;
        }

        $item->update(['quantity' => $item->quantity - 1]);

        return $item->fresh(['product.images', 'product.vendor', 'variant']);
    }

    public function updateQuantity(int $userId, int $productId, int $quantity, ?int $variantId = null): CartItem
    {
        $item = $this->findCartLine($userId, $productId, $variantId);

        if (! $item) {
            throw new \RuntimeException('Cart item not found.');
        }

        $item->update(['quantity' => $quantity]);

        return $item->fresh(['product.images', 'product.vendor', 'variant']);
    }

    public function removeItem(int $userId, int $id, ?int $variantId = null): void
    {
        // App usually sends cart line id from GET /cart (`data[].id`). Also accept product_id.
        $byCartItemId = CartItem::query()
            ->where('user_id', $userId)
            ->where('id', $id)
            ->first();

        if ($byCartItemId) {
            $byCartItemId->delete();

            return;
        }

        $query = CartItem::query()
            ->where('user_id', $userId)
            ->where('product_id', $id);

        if ($variantId) {
            $query->where('variant_id', $variantId);
        }

        $deleted = $query->delete();

        if ($deleted === 0) {
            throw new \RuntimeException('Cart item not found.');
        }
    }

    /**
     * Resolve a cart line by cart_items.id OR product_id (+ optional variant_id).
     */
    protected function findCartLine(int $userId, int $id, ?int $variantId): ?CartItem
    {
        $byCartItemId = CartItem::query()
            ->where('user_id', $userId)
            ->where('id', $id)
            ->first();

        if ($byCartItemId) {
            return $byCartItemId;
        }

        if ($variantId) {
            return $this->cartRepository->findUserItem($userId, $id, $variantId);
        }

        $lines = CartItem::query()
            ->where('user_id', $userId)
            ->where('product_id', $id)
            ->get();

        if ($lines->count() > 1) {
            throw new \RuntimeException('This product has more than one pack in the cart. Send variant_id or use cart item id.');
        }

        return $lines->first();
    }

    protected function resolveVariantId(Product $product, ?int $variantId): ?int
    {
        if ($product->variants->isEmpty()) {
            return null;
        }

        if ($variantId) {
            $match = $product->variants->firstWhere('id', $variantId);
            if (! $match) {
                throw new \RuntimeException('That pack size is not available for this product.');
            }

            return $match->id;
        }

        return $product->defaultVariant()?->id;
    }

    public function getCheckoutSummary(int $userId): array
    {
        $items = $this->cartRepository->getUserCart($userId);
        $subtotal = 0;
        $itemCount = 0;

        foreach ($items as $item) {
            if ($item->product) {
                $subtotal += $item->unitPrice() * $item->quantity;
                $itemCount += $item->quantity;
            }
        }

        $addresses = $this->addressRepository->forUser($userId);
        $defaultAddress = $addresses->firstWhere('is_default', true);

        $vendorGroups = [];
        $deliveryTotal = 0.0;

        foreach ($items->groupBy(fn ($item) => $item->product?->vendor_id ?? 0) as $vendorKey => $vendorItems) {
            $vendor = $vendorItems->first()?->product?->vendor;
            $groupSubtotal = 0.0;
            foreach ($vendorItems as $line) {
                $groupSubtotal += $line->unitPrice() * $line->quantity;
            }

            $delivery = null;
            try {
                $delivery = $this->deliveryPricing->quoteForLines($vendorItems);
                unset($delivery['vehicle']);
            } catch (\RuntimeException) {
                $delivery = null;
            }

            $deliveryCharge = (float) ($delivery['delivery_charge'] ?? 0);
            $deliveryTotal += $deliveryCharge;

            $vendorGroups[] = [
                'vendor_id' => $vendorKey === 0 || $vendorKey === '0' ? null : (int) $vendorKey,
                'vendor' => $vendor,
                'vendor_label' => $vendor
                    ? ($vendor->business_name ?: $vendor->name)
                    : 'Paint Store',
                'items' => $vendorItems->values(),
                'item_count' => $vendorItems->sum('quantity'),
                'subtotal' => round($groupSubtotal, 2),
                'delivery_charge' => $deliveryCharge,
                'grand_total' => round($groupSubtotal + $deliveryCharge, 2),
                'delivery' => $delivery,
            ];
        }

        $primaryVendor = count($vendorGroups) === 1 ? ($vendorGroups[0]['vendor'] ?? null) : null;

        return [
            'items' => $items,
            'vendors' => $vendorGroups,
            'vendor_count' => count($vendorGroups),
            'item_count' => $itemCount,
            'subtotal' => round($subtotal, 2),
            'total_amount' => round($subtotal, 2),
            'delivery_charge' => round($deliveryTotal, 2),
            'grand_total' => round($subtotal + $deliveryTotal, 2),
            'delivery' => count($vendorGroups) === 1 ? ($vendorGroups[0]['delivery'] ?? null) : [
                'note' => 'Delivery fee is calculated separately for each vendor.',
                'collect_on_delivery' => true,
            ],
            'vendor' => $primaryVendor,
            'vendor_label' => $primaryVendor
                ? ($primaryVendor->business_name ?: $primaryVendor->name)
                : (count($vendorGroups) > 1 ? count($vendorGroups).' vendors' : ($items->isNotEmpty() ? 'Paint Store' : null)),
            'addresses' => $addresses,
            'default_address' => $defaultAddress,
        ];
    }

    protected function vendorIdFromCart(Collection $cartItems): ?int
    {
        $firstProduct = $cartItems->first()?->product;

        return $firstProduct?->vendor_id;
    }

    protected function vendorUserFromCart(Collection $cartItems): ?User
    {
        $firstProduct = $cartItems->first()?->product;

        if (! $firstProduct) {
            return null;
        }

        if ($firstProduct->relationLoaded('vendor')) {
            return $firstProduct->vendor;
        }

        return $firstProduct->vendor()->first();
    }
}
