<?php

namespace App\Repositories;

use App\Models\CartItem;
use App\Support\CartOwner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class CartRepository extends BaseRepository
{
    public function __construct(CartItem $model)
    {
        parent::__construct($model);
    }

    public function getCart(CartOwner $owner): Collection
    {
        $items = $this->ownerQuery($owner)
            ->with(['product.images', 'product.vendor', 'product.category', 'product.grade', 'product.variants', 'variant'])
            ->get();

        $staleIds = $items
            ->filter(fn (CartItem $item) => ! $item->product)
            ->pluck('id');

        if ($staleIds->isNotEmpty()) {
            $this->model->newQuery()->whereIn('id', $staleIds)->delete();
            $items = $items->reject(fn (CartItem $item) => ! $item->product)->values();
        }

        return $items;
    }

    /** @deprecated Use getCart(CartOwner) */
    public function getUserCart(int $userId): Collection
    {
        return $this->getCart(new CartOwner(userId: $userId));
    }

    public function findItem(CartOwner $owner, int $productId, ?int $variantId = null): ?CartItem
    {
        return $this->ownerQuery($owner)
            ->where('product_id', $productId)
            ->when(
                $variantId,
                fn ($q) => $q->where('variant_id', $variantId),
                fn ($q) => $q->whereNull('variant_id'),
            )
            ->first();
    }

    /** @deprecated Use findItem(CartOwner, ...) */
    public function findUserItem(int $userId, int $productId, ?int $variantId = null): ?CartItem
    {
        return $this->findItem(new CartOwner(userId: $userId), $productId, $variantId);
    }

    public function clearCart(CartOwner $owner): void
    {
        $this->ownerQuery($owner)->delete();
    }

    /** @deprecated Use clearCart(CartOwner) */
    public function clearUserCart(int $userId): void
    {
        $this->clearCart(new CartOwner(userId: $userId));
    }

    public function ownerQuery(CartOwner $owner): Builder
    {
        $query = $this->model->newQuery();

        if ($owner->userId !== null) {
            return $query->where('user_id', $owner->userId)->whereNull('guest_id');
        }

        return $query->where('guest_id', $owner->guestId)->whereNull('user_id');
    }
}
