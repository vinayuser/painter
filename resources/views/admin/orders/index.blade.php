@extends('admin.layout')

@section('title', 'Orders')

@section('content')
<style>
    .order-group-block { border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 1rem; overflow: hidden; background: #fff; }
    .order-group-head { background: #f8fafc; padding: .75rem 1rem; border-bottom: 1px solid #e2e8f0; display: flex; flex-wrap: wrap; gap: .75rem 1.25rem; align-items: center; justify-content: space-between; }
    .order-group-head-main { display: flex; flex-wrap: wrap; gap: .35rem 1rem; align-items: center; }
    .order-group-meta { display: flex; flex-wrap: wrap; gap: .35rem .75rem; align-items: center; }
    .order-group-number { font-size: 1.05rem; font-weight: 700; letter-spacing: .02em; }
    .order-sub-table { margin: 0; }
    .order-sub-table th { white-space: nowrap; font-size: .75rem; text-transform: uppercase; color: #64748b; border-top: 0; }
    .order-sub-table td { vertical-align: middle; }
    .order-sub-label { font-size: .7rem; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: #64748b; }
    .order-sub-indent { padding-left: .25rem; border-left: 3px solid #cbd5e1; margin-left: .15rem; }
</style>

<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-shopping-cart mr-1"></i> Orders</h3>
        <div class="card-tools text-muted text-sm">
            One customer order (parent) may contain multiple vendor sub-orders
        </div>
    </div>
    <div class="card-body">
        <form method="GET" class="filter-bar mb-3">
            <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" style="width:200px;" placeholder="Order # / customer">
            <select name="status" class="form-control form-control-sm" style="width:auto;">
                <option value="">All Statuses</option>
                @foreach(\App\Enums\OrderStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <select name="payment_method" class="form-control form-control-sm" style="width:auto;">
                <option value="">All Payment Methods</option>
                @foreach(\App\Enums\PaymentMethod::cases() as $method)
                    <option value="{{ $method->value }}" @selected(request('payment_method') === $method->value)>{{ $method->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-sm btn-secondary"><i class="fas fa-filter"></i> Filter</button>
            @if(request()->hasAny(['q', 'status', 'payment_method']))
                <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-default">Reset</a>
            @endif
        </form>

        @forelse($groups as $group)
            @php
                $subOrders = $group->orders;
                $firstSub = $subOrders->first();
                $vendorCount = $subOrders->count();
            @endphp
            <div class="order-group-block">
                <div class="order-group-head">
                    <div class="order-group-head-main">
                        <div>
                            <div class="order-sub-label">Parent order</div>
                            <div class="order-group-number">{{ $group->group_number }}</div>
                        </div>
                        <div>
                            <div class="order-sub-label">Customer</div>
                            @if($group->customer)
                                <a href="{{ route('admin.users.show', $group->customer) }}"><strong>{{ $group->customer->name }}</strong></a>
                                <div class="text-muted text-sm">{{ $group->customer->phone }}</div>
                            @else
                                —
                            @endif
                        </div>
                        <div>
                            <div class="order-sub-label">Vendors</div>
                            <strong>{{ $vendorCount }}</strong>
                            <span class="text-muted text-sm">sub-order{{ $vendorCount === 1 ? '' : 's' }}</span>
                        </div>
                        <div>
                            <div class="order-sub-label">Group total</div>
                            <strong>₹{{ number_format((float) $group->grand_total, 2) }}</strong>
                            <div class="text-muted text-sm">
                                Products ₹{{ number_format((float) $group->products_total, 2) }}
                                · Delivery ₹{{ number_format((float) $group->delivery_total, 2) }}
                            </div>
                        </div>
                    </div>
                    <div class="order-group-meta">
                        <span class="badge badge-gray">{{ $group->payment_method?->label() ?? '—' }}</span>
                        <span class="badge badge-{{ $group->payment_status?->value === 'paid' ? 'green' : 'yellow' }}">{{ $group->payment_status?->label() ?? '—' }}</span>
                        <span class="badge badge-blue">{{ $group->order_status?->label() ?? '—' }}</span>
                        <span class="text-muted text-sm">{{ format_ist($group->created_at, 'M d, H:i') }}</span>
                        @if($firstSub)
                            <a href="{{ route('admin.orders.show', $firstSub) }}" class="btn btn-sm btn-info">
                                <i class="fas fa-eye"></i> Open
                            </a>
                        @endif
                        @if($group->order_status?->value !== 'cancelled')
                            <form method="POST" action="{{ route('admin.order-groups.cancel', $group) }}" class="d-inline" onsubmit="return confirm('Cancel this entire parent order and all vendor sub-orders?');">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-times"></i> Cancel parent</button>
                            </form>
                        @endif
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm order-sub-table mb-0">
                        <thead>
                            <tr>
                                <th>Sub-order</th>
                                <th>Vendor</th>
                                <th>Amount</th>
                                <th>Delivery</th>
                                <th>Payload</th>
                                <th>Packing</th>
                                <th>Status</th>
                                <th>Driver</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($subOrders as $order)
                                <tr>
                                    <td>
                                        <div class="order-sub-indent">
                                            <strong>{{ $order->order_number }}</strong>
                                            <div class="text-muted text-sm">#{{ $order->sub_order_index }} of {{ $vendorCount }}</div>
                                        </div>
                                    </td>
                                    <td>{{ $order->vendor?->business_name ?? $order->vendor?->name ?? 'Platform' }}</td>
                                    <td>
                                        ₹{{ number_format((float) $order->total_amount, 2) }}
                                        <div class="text-muted text-sm">Collect ₹{{ number_format($order->amountToCollect(), 0) }}</div>
                                    </td>
                                    <td>₹{{ number_format((float) $order->delivery_charge, 2) }}</td>
                                    <td>
                                        @if($order->payload_kg !== null)
                                            <strong>{{ rtrim(rtrim(number_format((float) $order->payload_kg, 1, '.', ''), '0'), '.') }} kg</strong>
                                            @if($order->delivery_vehicle)
                                                <div class="text-muted text-sm">{{ $order->delivery_vehicle->label() }}</div>
                                            @endif
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge {{ $order->vendor_packing_status?->value === 'packed' ? 'badge-green' : 'badge-yellow' }}">
                                            {{ $order->vendor_packing_status?->label() ?? '—' }}
                                        </span>
                                    </td>
                                    <td><span class="badge badge-blue">{{ $order->order_status?->label() ?? '—' }}</span></td>
                                    <td>
                                        @if($order->deliveryAgent)
                                            {{ $order->deliveryAgent->name }}
                                            @if($order->deliveryAgent->vehicle_type)
                                                <div class="text-muted text-sm">{{ $order->deliveryAgent->vehicle_type->label() }}</div>
                                            @endif
                                        @else
                                            <span class="badge badge-yellow">Unassigned</span>
                                        @endif
                                    </td>
                                    <td class="text-nowrap">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-xs btn-info" title="View sub-order"><i class="fas fa-eye"></i></a>
                                        <a href="{{ route('admin.orders.edit', $order) }}" class="btn btn-xs btn-primary" title="Assign driver">
                                            <i class="fas fa-user-check"></i> {{ $order->delivery_agent_id ? 'Reassign' : 'Assign' }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="text-center text-muted py-5">No orders found.</div>
        @endforelse
    </div>
    <div class="card-footer">{{ $groups->withQueryString()->links() }}</div>
</div>
@endsection
