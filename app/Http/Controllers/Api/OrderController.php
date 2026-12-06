<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\CreateOrderRequest;
use App\Http\Requests\Payment\VerifyPaymentRequest;
use App\Http\Resources\OrderGroupResource;
use App\Http\Resources\OrderResource;
use App\Http\Resources\PaymentResource;
use App\Models\Order;
use App\Repositories\OrderGroupRepository;
use App\Repositories\OrderRepository;
use App\Services\OrderService;
use App\Services\RazorpayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        protected OrderRepository $orderRepository,
        protected OrderGroupRepository $orderGroupRepository,
        protected OrderService $orderService,
        protected RazorpayService $razorpayService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $groups = $this->orderGroupRepository->forCustomer(
            auth('api')->id(),
            (int) $request->get('per_page', 15)
        );

        return OrderGroupResource::collection($groups)->response();
    }

    public function store(CreateOrderRequest $request): JsonResponse
    {
        try {
            $group = $this->orderService->createFromCart(
                auth('api')->id(),
                $request->validated()
            );

            return response()->json([
                'message' => 'Order created successfully.',
                'data' => new OrderGroupResource($group),
            ], 201);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function show(int $id): JsonResponse
    {
        $customerId = auth('api')->id();
        $group = $this->orderGroupRepository->findForCustomer($id, $customerId);

        // Allow lookup by sub-order id for older clients.
        if (! $group) {
            $sub = $this->orderRepository->findWithRelations($id);
            if ($sub && $sub->customer_id === $customerId && $sub->order_group_id) {
                $group = $this->orderGroupRepository->findForCustomer($sub->order_group_id, $customerId);
            }
        }

        if (! $group) {
            return response()->json(['message' => 'Order not found.'], 404);
        }

        return response()->json(['data' => new OrderGroupResource($group)]);
    }

    public function cancel(int $id): JsonResponse
    {
        $group = $this->resolveCustomerGroup($id);

        if (! $group) {
            return response()->json(['message' => 'Order not found.'], 404);
        }

        try {
            $group = $this->orderService->customerCancelGroup($group);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Order cancelled successfully.',
            'data' => new OrderGroupResource($group->load([
                'orders.items.product.variants',
                'orders.items.variant',
                'orders.vendor',
                'payment',
                'customer',
            ])),
        ]);
    }

    public function initiatePayment(int $id): JsonResponse
    {
        $group = $this->resolveCustomerGroup($id);

        if (! $group) {
            return response()->json(['message' => 'Order not found.'], 404);
        }

        if ($group->payment_method?->value === 'cod') {
            return response()->json(['message' => 'This order uses Cash on Delivery. No online payment required.'], 422);
        }

        if (! $this->razorpayService->isConfigured()) {
            return response()->json(['message' => 'Payment gateway not configured.'], 503);
        }

        try {
            $paymentData = $this->razorpayService->createOrderForGroup($group);

            return response()->json([
                'message' => 'Payment initiated.',
                'data' => $paymentData,
                'order' => new OrderGroupResource($group->fresh([
                    'orders.items.product.variants',
                    'orders.items.variant',
                    'orders.vendor',
                    'payment',
                ])),
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage() ?: 'Failed to initiate payment.'], 500);
        }
    }

    public function verifyPayment(VerifyPaymentRequest $request): JsonResponse
    {
        try {
            $payment = $this->razorpayService->verifyPayment($request->validated());

            if ($payment->customer_id !== auth('api')->id()) {
                return response()->json(['message' => 'Unauthorized.'], 403);
            }

            $group = $payment->orderGroup?->load([
                'orders.items.product.variants',
                'orders.items.variant',
                'orders.vendor',
                'payment',
                'customer',
            ]);

            return response()->json([
                'message' => 'Payment verified successfully.',
                'data' => new PaymentResource($payment),
                'order' => $group
                    ? new OrderGroupResource($group)
                    : new OrderResource($payment->order->load(['items', 'payment'])),
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Payment verification failed.'], 422);
        }
    }

    protected function resolveCustomerGroup(int $id): ?\App\Models\OrderGroup
    {
        $customerId = auth('api')->id();
        $group = $this->orderGroupRepository->findForCustomer($id, $customerId);

        if ($group) {
            return $group;
        }

        $sub = Order::query()->where('customer_id', $customerId)->find($id);
        if ($sub?->order_group_id) {
            return $this->orderGroupRepository->findForCustomer($sub->order_group_id, $customerId);
        }

        return null;
    }
}
