@extends('admin.layout')

@section('title', 'Orders')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-shopping-cart mr-1"></i> Orders</h3>
    </div>
    <div class="card-body">
        <form method="GET" class="filter-bar">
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
        </form>

        <div class="table-responsive">
            <table class="table table-striped table-hover table-sm">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Vendor</th>
                        <th>Amount</th>
                        <th>Payload</th>
                        <th>Payment</th>
                        <th>Packing</th>
                        <th>Status</th>
                        <th>Agent</th>
                        <th>Created</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($orders as $order)
                        <tr>
                            <td>
                                <strong>{{ $order->order_number }}</strong>
                                @if($order->group)
                                    <div class="text-muted text-sm">Parent {{ $order->group->group_number }}</div>
                                @endif
                            </td>
                            <td><a href="{{ route('admin.users.show', $order->customer) }}">{{ $order->customer->name }}</a></td>
                            <td>{{ $order->vendor?->business_name ?? $order->vendor?->name ?? 'Platform' }}</td>
                            <td>
                                ₹{{ number_format($order->grandTotal(), 2) }}
                                <div class="text-muted text-sm">+₹{{ number_format($order->delivery_charge, 0) }} delivery</div>
                            </td>
                            <td>
                                @if($order->payload_kg !== null)
                                    <strong>{{ rtrim(rtrim(number_format((float)$order->payload_kg, 1, '.', ''), '0'), '.') }} kg</strong>
                                    @if($order->delivery_vehicle)
                                        <div class="text-muted text-sm">{{ $order->delivery_vehicle->label() }}</div>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                <span class="badge badge-gray">{{ $order->payment_method->label() }}</span>
                                <span class="badge {{ $order->payment_status->value === 'paid' ? 'badge-green' : 'badge-yellow' }}">{{ $order->payment_status->label() }}</span>
                            </td>
                            <td><span class="badge {{ $order->vendor_packing_status->value === 'packed' ? 'badge-green' : 'badge-yellow' }}">{{ $order->vendor_packing_status->label() }}</span></td>
                            <td><span class="badge badge-blue">{{ $order->order_status->label() }}</span></td>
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
                            <td class="text-sm">{{ format_ist($order->created_at, 'M d, H:i') }}</td>
                            <td class="text-nowrap">
                                <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-xs btn-info" title="View"><i class="fas fa-eye"></i></a>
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
    <div class="card-footer">{{ $orders->withQueryString()->links() }}</div>
</div>
@endsection
