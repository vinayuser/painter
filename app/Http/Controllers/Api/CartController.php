<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cart\AddToCartRequest;
use App\Http\Requests\Cart\UpdateCartRequest;
use App\Http\Resources\CartItemResource;
use App\Http\Resources\CheckoutResource;
use App\Http\Resources\VendorSummaryResource;
use App\Services\CartService;
use App\Support\CartOwner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class CartController extends Controller
{
    public function __construct(
        protected CartService $cartService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        try {
            $owner = $this->resolveOwner($request);
            $summary = $this->cartService->getCheckoutSummary($owner);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage(), 'error' => 'guest_or_login_required'], 401);
        }

        return response()->json([
            'data' => CartItemResource::collection($summary['items']),
            'summary' => [
                'item_count' => $summary['item_count'],
                'vendor_count' => (int) ($summary['vendor_count'] ?? 0),
                'vendors' => collect($summary['vendors'] ?? [])->map(fn (array $group) => [
                    'vendor_id' => $group['vendor_id'],
                    'vendor' => $group['vendor'] ? new VendorSummaryResource($group['vendor']) : null,
                    'vendor_label' => $group['vendor_label'],
                    'item_count' => $group['item_count'],
                    'subtotal' => (float) $group['subtotal'],
                    'delivery_charge' => (float) $group['delivery_charge'],
                    'grand_total' => (float) $group['grand_total'],
                    'delivery' => $group['delivery'],
                ])->values(),
                'subtotal' => (float) $summary['subtotal'],
                'total_amount' => (float) $summary['total_amount'],
                'delivery_charge' => (float) ($summary['delivery_charge'] ?? 0),
                'grand_total' => (float) ($summary['grand_total'] ?? $summary['total_amount']),
                'delivery' => $summary['delivery'] ?? null,
                'vendor' => $summary['vendor']
                    ? new VendorSummaryResource($summary['vendor'])
                    : null,
                'vendor_label' => $summary['vendor_label'],
                'requires_login' => (bool) ($summary['requires_login'] ?? false),
                'login_message' => $summary['login_message'] ?? null,
            ],
        ]);
    }

    public function checkout(Request $request): JsonResponse
    {
        try {
            $owner = $this->resolveOwner($request);
            $summary = $this->cartService->getCheckoutSummary($owner);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage(), 'error' => 'guest_or_login_required'], 401);
        }

        if ($summary['items']->isEmpty()) {
            return response()->json(['message' => 'Your cart is empty.'], 422);
        }

        return response()->json([
            'message' => 'Checkout summary.',
            'data' => new CheckoutResource($summary),
        ]);
    }

    public function store(AddToCartRequest $request): JsonResponse
    {
        try {
            $item = $this->cartService->addItem(
                $this->resolveOwner($request),
                $request->integer('product_id'),
                $request->integer('quantity'),
                $request->boolean('replace'),
                $request->integer('variant_id') ?: null,
            );

            return response()->json([
                'message' => 'Product added to cart.',
                'data' => new CartItemResource($item),
            ], 201);
        } catch (RuntimeException $e) {
            $code = str_contains($e->getMessage(), 'X-Guest-Id') || str_contains($e->getMessage(), 'Login') ? 401 : 422;

            return response()->json(['message' => $e->getMessage()], $code);
        }
    }

    public function increment(Request $request, int $productId): JsonResponse
    {
        try {
            $item = $this->cartService->increment(
                $this->resolveOwner($request),
                $productId,
                $this->variantIdFromRequest($request),
            );

            return response()->json([
                'message' => 'Quantity increased.',
                'data' => new CartItemResource($item),
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
    }

    public function decrement(Request $request, int $productId): JsonResponse
    {
        try {
            $item = $this->cartService->decrement(
                $this->resolveOwner($request),
                $productId,
                $this->variantIdFromRequest($request),
            );

            return response()->json([
                'message' => $item ? 'Quantity decreased.' : 'Item removed from cart.',
                'data' => $item ? new CartItemResource($item) : null,
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
    }

    public function update(UpdateCartRequest $request, int $productId): JsonResponse
    {
        try {
            $item = $this->cartService->updateQuantity(
                $this->resolveOwner($request),
                $productId,
                $request->integer('quantity'),
                $this->variantIdFromRequest($request),
            );

            return response()->json([
                'message' => 'Cart updated.',
                'data' => new CartItemResource($item),
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
    }

    public function destroy(Request $request, int $productId): JsonResponse
    {
        try {
            $this->cartService->removeItem(
                $this->resolveOwner($request),
                $productId,
                $this->variantIdFromRequest($request),
            );

            return response()->json(['message' => 'Item removed from cart.']);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
    }

    protected function resolveOwner(Request $request): CartOwner
    {
        if ($request->bearerToken()) {
            try {
                auth('api')->setToken($request->bearerToken())->authenticate();
            } catch (Throwable) {
                // Fall through to guest id.
            }
        }

        return CartOwner::fromRequest($request);
    }

    protected function variantIdFromRequest(Request $request): ?int
    {
        $variantId = $request->input('variant_id', $request->query('variant_id'));

        if ($variantId === null || $variantId === '') {
            return null;
        }

        return (int) $variantId ?: null;
    }
}
