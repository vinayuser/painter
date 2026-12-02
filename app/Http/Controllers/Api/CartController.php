<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cart\AddToCartRequest;
use App\Http\Requests\Cart\UpdateCartRequest;
use App\Http\Resources\CartItemResource;
use App\Http\Resources\CheckoutResource;
use App\Http\Resources\VendorSummaryResource;
use App\Repositories\CartRepository;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(
        protected CartRepository $cartRepository,
        protected CartService $cartService,
    ) {}

    public function index(): JsonResponse
    {
        $summary = $this->cartService->getCheckoutSummary(auth('api')->id());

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
            ],
        ]);
    }

    public function checkout(): JsonResponse
    {
        $summary = $this->cartService->getCheckoutSummary(auth('api')->id());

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
                auth('api')->id(),
                $request->integer('product_id'),
                $request->integer('quantity'),
                $request->boolean('replace'),
                $request->integer('variant_id') ?: null,
            );

            return response()->json([
                'message' => 'Product added to cart.',
                'data' => new CartItemResource($item),
            ], 201);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function increment(Request $request, int $productId): JsonResponse
    {
        try {
            $item = $this->cartService->increment(
                auth('api')->id(),
                $productId,
                $this->variantIdFromRequest($request),
            );

            return response()->json([
                'message' => 'Quantity increased.',
                'data' => new CartItemResource($item),
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
    }

    public function decrement(Request $request, int $productId): JsonResponse
    {
        try {
            $item = $this->cartService->decrement(
                auth('api')->id(),
                $productId,
                $this->variantIdFromRequest($request),
            );

            return response()->json([
                'message' => $item ? 'Quantity decreased.' : 'Item removed from cart.',
                'data' => $item ? new CartItemResource($item) : null,
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
    }

    public function update(UpdateCartRequest $request, int $productId): JsonResponse
    {
        try {
            $item = $this->cartService->updateQuantity(
                auth('api')->id(),
                $productId,
                $request->integer('quantity'),
                $this->variantIdFromRequest($request),
            );

            return response()->json([
                'message' => 'Cart updated.',
                'data' => new CartItemResource($item),
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
    }

    public function destroy(Request $request, int $productId): JsonResponse
    {
        try {
            // `{productId}` accepts cart line id (`data[].id`) or product_id.
            $this->cartService->removeItem(
                auth('api')->id(),
                $productId,
                $this->variantIdFromRequest($request),
            );

            return response()->json(['message' => 'Item removed from cart.']);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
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
