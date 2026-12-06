<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderGroup;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        protected NotificationService $notifications,
        protected OrderService $orderService,
    ) {}

    public function index(Request $request): View
    {
        $groups = OrderGroup::query()
            ->with([
                'customer',
                'orders' => fn ($q) => $q->orderBy('sub_order_index'),
                'orders.vendor',
                'orders.deliveryAgent',
            ])
            ->when($request->status, fn ($q, $s) => $q->where('order_status', $s))
            ->when($request->payment_method, fn ($q, $m) => $q->where('payment_method', $m))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = trim((string) $request->get('q'));
                $q->where(function ($inner) use ($term) {
                    $inner->where('group_number', 'like', "%{$term}%")
                        ->orWhereHas('orders', fn ($oq) => $oq->where('order_number', 'like', "%{$term}%"))
                        ->orWhereHas('customer', function ($cq) use ($term) {
                            $cq->where('name', 'like', "%{$term}%")
                                ->orWhere('phone', 'like', "%{$term}%");
                        });
                });
            })
            ->latest()
            ->paginate(15);

        return view('admin.orders.index', compact('groups'));
    }

    public function show(Order $order): View
    {
        $order->load(['items.product', 'customer', 'deliveryAgent', 'vendor', 'payment', 'group.orders.vendor']);

        $siblingOrders = $order->order_group_id
            ? $order->group->orders->where('id', '!=', $order->id)->values()
            : collect();

        return view('admin.orders.show', compact('order', 'siblingOrders'));
    }

    public function edit(Order $order): View
    {
        $order->load(['items', 'customer', 'deliveryAgent', 'vendor', 'payment']);

        $agents = User::query()
            ->where('role', UserRole::DeliveryAgent)
            ->where('is_active', true)
            ->orderByRaw('CASE WHEN vehicle_type = ? THEN 0 ELSE 1 END', [$order->delivery_vehicle?->value])
            ->orderBy('name')
            ->get();

        $agentsJson = $agents->mapWithKeys(function (User $agent) {
            $type = $agent->vehicle_type;

            return [
                (string) $agent->id => [
                    'id' => $agent->id,
                    'name' => $agent->name,
                    'phone' => $agent->phone,
                    'vehicle_number' => $agent->vehicle_number,
                    'vehicle_type' => $type?->value,
                    'vehicle_label' => $type?->label(),
                    'max_kg' => $type ? $type->maxKg() : null,
                    'min_kg' => $type ? $type->minKg() : null,
                    'range_label' => $type?->rangeLabel(),
                    'flat_fee' => $type ? $type->flatFee() : null,
                    'load_guide' => $type?->loadGuide(),
                ],
            ];
        })->all();

        return view('admin.orders.form', [
            'order' => $order,
            'agents' => $agents,
            'agentsJson' => $agentsJson,
            'orderStatuses' => OrderStatus::cases(),
            'paymentStatuses' => PaymentStatus::cases(),
            'deliveryStatuses' => DeliveryStatus::cases(),
        ]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'delivery_agent_id' => ['nullable', 'exists:users,id'],
            'delivery_charge' => [
                Rule::requiredIf(fn () => $request->filled('delivery_agent_id') && ! $order->delivery_charge),
                'nullable', 'numeric', 'min:0',
            ],
            'payment_status' => ['required', Rule::in(array_column(PaymentStatus::cases(), 'value'))],
            'order_status' => ['required', Rule::in(array_column(OrderStatus::cases(), 'value'))],
            'delivery_status' => ['required', Rule::in(array_column(DeliveryStatus::cases(), 'value'))],
            'shipping_address' => ['required', 'string'],
            'shipping_phone' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string'],
        ]);

        // Keep payload-based delivery_charge even if agent is cleared — customer was quoted that fee.
        if (empty($data['delivery_agent_id'])) {
            unset($data['delivery_charge']);
        }

        $previousAgentId = $order->delivery_agent_id;

        if (! empty($data['delivery_agent_id']) && in_array($order->order_status, [OrderStatus::Pending, OrderStatus::Packed], true)) {
            $data['order_status'] = OrderStatus::Assigned->value;
            $data['delivery_status'] = DeliveryStatus::Pending->value;
        }

        $order->update($data);
        $order = $order->fresh(['customer', 'deliveryAgent', 'vendor', 'group']);

        if ($order->group) {
            $order->group->syncStatusFromChildren();
        }

        if (! empty($data['delivery_agent_id']) && (int) $data['delivery_agent_id'] !== (int) $previousAgentId) {
            $this->notifications->deliveryAssigned($order);
        }

        return redirect()->route('admin.orders.show', $order)->with('success', 'Order updated successfully.');
    }

    public function cancel(Order $order): RedirectResponse
    {
        try {
            $this->orderService->cancelSubOrder($order);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.orders.show', $order)->with('success', 'Sub-order cancelled.');
    }

    public function cancelGroup(OrderGroup $orderGroup): RedirectResponse
    {
        $this->orderService->cancelGroup($orderGroup);
        $first = $orderGroup->orders()->orderBy('sub_order_index')->first();

        if ($first) {
            return redirect()->route('admin.orders.show', $first)->with('success', 'Entire order group cancelled.');
        }

        return redirect()->route('admin.orders.index')->with('success', 'Order group cancelled.');
    }
}
