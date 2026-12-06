<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use App\Repositories\AddressRepository;
use App\Repositories\CartRepository;
use App\Support\CartOwner;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class CartService
{
    public function __construct(
        protected CartRepository $cartRepository,
        protected AddressRepository $addressRepository,
        protected DeliveryPricingService $deliveryPricing,
    ) {}

    public function addItem(CartOwner $owner, int $productId, int $quantity, bool $replace = false, ?int $variantId = null): CartItem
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

        $existing = $this->cartRepository->findItem($owner, $productId, $variantId);

        if ($existing) {
            $existing->update(['quantity' => $existing->quantity + $quantity]);

            return $existing->fresh(['product.images', 'product.vendor', 'variant']);
        }

        if ($replace) {
            $this->cartRepository->clearCart($owner);
        }

        return $this->cartRepository->create([
            'user_id' => $owner->userId,
            'guest_id' => $owner->guestId,
            'product_id' => $productId,
            'variant_id' => $variantId,
            'quantity' => $quantity,
        ])->load(['product.images', 'product.vendor', 'variant']);
    }

    public function increment(CartOwner $owner, int $productId, ?int $variantId = null): CartItem
    {
        $item = $this->findCartLine($owner, $productId, $variantId);

        if (! $item) {
            throw new \RuntimeException('Cart item not found.');
        }

        $item->update(['quantity' => $item->quantity + 1]);

        return $item->fresh(['product.images', 'product.vendor', 'variant']);
    }

    public function decrement(CartOwner $owner, int $productId, ?int $variantId = null): ?CartItem
    {
        $item = $this->findCartLine($owner, $productId, $variantId);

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

    public function updateQuantity(CartOwner $owner, int $productId, int $quantity, ?int $variantId = null): CartItem
    {
        $item = $this->findCartLine($owner, $productId, $variantId);

        if (! $item) {
            throw new \RuntimeException('Cart item not found.');
        }

        $item->update(['quantity' => $quantity]);

        return $item->fresh(['product.images', 'product.vendor', 'variant']);
    }

    public function removeItem(CartOwner $owner, int $id, ?int $variantId = null): void
    {
        $byCartItemId = $this->cartRepository->ownerQuery($owner)->where('id', $id)->first();

        if ($byCartItemId) {
            $byCartItemId->delete();

            return;
        }

        $query = $this->cartRepository->ownerQuery($owner)->where('product_id', $id);

        if ($variantId) {
            $query->where('variant_id', $variantId);
        }

        if ($query->delete() === 0) {
            throw new \RuntimeException('Cart item not found.');
        }
    }

    /**
     * Move guest cart lines into the authenticated user cart (sum quantities on conflict).
     */
    public function mergeGuestCartIntoUser(string $guestId, int $userId): void
    {
        $guestId = trim($guestId);
        if ($guestId === '') {
            return;
        }

        DB::transaction(function () use ($guestId, $userId): void {
            $guestOwner = new CartOwner(guestId: $guestId);
            $userOwner = new CartOwner(userId: $userId);
            $guestItems = $this->cartRepository->getCart($guestOwner);

            foreach ($guestItems as $guestItem) {
                $existing = $this->cartRepository->findItem(
                    $userOwner,
                    (int) $guestItem->product_id,
                    $guestItem->variant_id ? (int) $guestItem->variant_id : null,
                );

                if ($existing) {
                    $existing->update(['quantity' => $existing->quantity + $guestItem->quantity]);
                    $guestItem->delete();
                } else {
                    $guestItem->update([
                        'user_id' => $userId,
                        'guest_id' => null,
                    ]);
                }
            }
        });
    }

    protected function findCartLine(CartOwner $owner, int $id, ?int $variantId): ?CartItem
    {
        $byCartItemId = $this->cartRepository->ownerQuery($owner)->where('id', $id)->first();

        if ($byCartItemId) {
            return $byCartItemId;
        }

        if ($variantId) {
            return $this->cartRepository->findItem($owner, $id, $variantId);
        }

        $lines = $this->cartRepository->ownerQuery($owner)->where('product_id', $id)->get();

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

    public function getCheckoutSummary(CartOwner $owner): array
    {
        $items = $this->cartRepository->getCart($owner);
        $subtotal = 0;
        $itemCount = 0;

        foreach ($items as $item) {
            if ($item->product) {
                $subtotal += $item->unitPrice() * $item->quantity;
                $itemCount += $item->quantity;
            }
        }

        $addresses = collect();
        $defaultAddress = null;
        if ($owner->userId !== null) {
            $addresses = $this->addressRepository->forUser($owner->userId);
            $defaultAddress = $addresses->firstWhere('is_default', true);
        }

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
            'requires_login' => $owner->isGuest(),
            'login_message' => $owner->isGuest()
                ? 'Login or register to add an address and place the order.'
                : null,
        ];
    }

    protected function vendorIdFromCart(Collection $cartItems): ?int
    {
        return $cartItems->first()?->product?->vendor_id;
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
