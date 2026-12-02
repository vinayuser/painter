@extends('admin.layout')

@section('title', 'Manage '.$order->order_number)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.orders.index') }}">Orders</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a></li>
    <li class="breadcrumb-item active">Assign driver</li>
@endsection

@section('content')
<div class="page-header">
    <div>
        <h1 class="mb-0">Process order: {{ $order->order_number }}</h1>
        <p class="text-muted mb-0 mt-1">Check payload → pick a matching delivery partner → save. Driver collects cash on delivery.</p>
    </div>
    <div>
        <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-info"><i class="fas fa-eye"></i> View</a>
        <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-default">Back</a>
    </div>
</div>

@include('partials.order-timers', ['order' => $order])

{{-- Step 1: Payload --}}
<div class="card card-outline card-info mb-3">
    <div class="card-header border-0">
        <h3 class="card-title"><span class="badge badge-info mr-1">1</span> Order payload</h3>
    </div>
    <div class="card-body pt-0">
        <div class="row">
            <div class="col-md-3 col-6 mb-2">
                <div class="text-muted text-sm text-uppercase">Payload</div>
                <div class="h4 mb-0">
                    @if($order->payload_kg !== null)
                        {{ rtrim(rtrim(number_format((float) $order->payload_kg, 2, '.', ''), '0'), '.') }} kg
                    @else
                        —
                    @endif
                </div>
            </div>
            <div class="col-md-3 col-6 mb-2">
                <div class="text-muted text-sm text-uppercase">Suggested vehicle</div>
                <div class="h5 mb-0">{{ $order->delivery_vehicle?->label() ?? '—' }}</div>
                @if($order->delivery_vehicle)
                    <div class="text-muted text-sm">Max {{ rtrim(rtrim(number_format($order->delivery_vehicle->maxKg(), 2, '.', ''), '0'), '.') }} kg</div>
                @endif
            </div>
            <div class="col-md-3 col-6 mb-2">
                <div class="text-muted text-sm text-uppercase">Delivery charge</div>
                <div class="h4 mb-0 text-success">₹{{ number_format($order->delivery_charge, 2) }}</div>
                <div class="text-muted text-sm">Cash on delivery</div>
            </div>
            <div class="col-md-3 col-6 mb-2">
                <div class="text-muted text-sm text-uppercase">Collect from customer</div>
                <div class="h4 mb-0">₹{{ number_format($order->amountToCollect(), 2) }}</div>
                <div class="text-muted text-sm">
                    @if($order->payment_method->value === 'online' && $order->payment_status->value === 'paid')
                        Delivery fee only (products paid online)
                    @else
                        Products + delivery
                    @endif
                </div>
            </div>
        </div>
        @if($order->delivery_vehicle)
            <p class="mb-0 mt-2 text-muted text-sm">
                <i class="fas fa-info-circle"></i> {{ $order->delivery_vehicle->loadGuide() }}
                · <a href="{{ route('admin.delivery-rates.index') }}">Edit vehicle rates</a>
            </p>
        @endif
    </div>
</div>

<div class="row">
    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header border-0"><h3 class="card-title">Order summary</h3></div>
            <div class="card-body pt-0">
                <dl class="row mb-0 text-sm">
                    <dt class="col-5">Customer</dt>
                    <dd class="col-7">{{ $order->customer->name }}<br><span class="text-muted">{{ $order->customer->phone ?? $order->shipping_phone }}</span></dd>
                    <dt class="col-5">Vendor</dt>
                    <dd class="col-7">{{ $order->vendor?->business_name ?? $order->vendor?->name ?? 'Platform' }}</dd>
                    <dt class="col-5">Products</dt>
                    <dd class="col-7">₹{{ number_format($order->total_amount, 2) }}</dd>
                    <dt class="col-5">Payment</dt>
                    <dd class="col-7">{{ $order->payment_method->label() }} · {{ $order->payment_status->label() }}</dd>
                    <dt class="col-5">Packing</dt>
                    <dd class="col-7">{{ $order->vendor_packing_status->label() }}@if($order->packed_at) · {{ format_ist($order->packed_at, 'd M, H:i') }}@endif</dd>
                    <dt class="col-5">Current partner</dt>
                    <dd class="col-7">{{ $order->deliveryAgent?->name ?? 'Not assigned' }}</dd>
                </dl>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header border-0"><h3 class="card-title">Items</h3></div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Product</th><th>Qty</th><th class="text-right">Subtotal</th></tr></thead>
                    <tbody>
                        @foreach($order->items as $item)
                            <tr>
                                <td>@include('partials.order-item-name', ['item' => $item])</td>
                                <td>{{ $item->quantity }}</td>
                                <td class="text-right">₹{{ number_format($item->subtotal, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card card-outline card-primary mb-3">
            <div class="card-header border-0">
                <h3 class="card-title"><span class="badge badge-primary mr-1">2</span> Assign delivery partner</h3>
            </div>
            <form method="POST" action="{{ route('admin.orders.update', $order) }}" id="orderForm">
                @csrf @method('PUT')
                <div class="card-body pt-0">
                    <div class="form-group">
                        <label>Select delivery partner</label>
                        <select name="delivery_agent_id" id="deliveryAgentSelect" class="form-control">
                            <option value="">-- None / unassign --</option>
                            @foreach($agents as $agent)
                                @php
                                    $matches = $order->delivery_vehicle && $agent->vehicle_type === $order->delivery_vehicle;
                                    $canCarry = $agent->vehicle_type
                                        && $order->payload_kg !== null
                                        && (float) $order->payload_kg <= $agent->vehicle_type->maxKg();
                                    $label = $agent->name;
                                    if ($agent->vehicle_type) {
                                        $label .= ' · '.$agent->vehicle_type->label();
                                    }
                                    if ($matches) {
                                        $label .= ' ✓ suggested';
                                    } elseif ($canCarry) {
                                        $label .= ' · can carry';
                                    } elseif ($agent->vehicle_type && $order->payload_kg !== null) {
                                        $label .= ' · overload';
                                    }
                                @endphp
                                <option value="{{ $agent->id }}" @selected(old('delivery_agent_id', $order->delivery_agent_id) == $agent->id)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <small class="form-text text-muted">
                            Partners with the suggested vehicle are listed first.
                            <a href="{{ route('admin.delivery-agents.create') }}">Add partner</a>
                        </small>
                    </div>

                    <div id="partner-detail" class="callout callout-info mb-3" style="display:none;">
                        <h5 class="mb-2" id="partner-detail-name">—</h5>
                        <div class="row text-sm">
                            <div class="col-sm-6 mb-2">
                                <div class="text-muted">Phone</div>
                                <div id="partner-detail-phone">—</div>
                            </div>
                            <div class="col-sm-6 mb-2">
                                <div class="text-muted">Vehicle number</div>
                                <div id="partner-detail-vehicle-no">—</div>
                            </div>
                            <div class="col-sm-6 mb-2">
                                <div class="text-muted">Vehicle type</div>
                                <div id="partner-detail-vehicle-type"><strong>—</strong></div>
                            </div>
                            <div class="col-sm-6 mb-2">
                                <div class="text-muted">Max load</div>
                                <div id="partner-detail-max-load"><strong>—</strong></div>
                            </div>
                            <div class="col-sm-6 mb-2">
                                <div class="text-muted">Delivery charge (this vehicle)</div>
                                <div id="partner-detail-fee" class="text-success"><strong>—</strong></div>
                            </div>
                            <div class="col-sm-6 mb-2">
                                <div class="text-muted">Fit for this order</div>
                                <div id="partner-detail-fit">—</div>
                            </div>
                        </div>
                        <p class="mb-0 text-muted text-sm" id="partner-detail-guide"></p>
                    </div>

                    <div id="partner-empty" class="alert alert-secondary py-2">
                        Select a delivery partner to see vehicle type, max load, and charges.
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Delivery charge (₹)</label>
                            <input type="number" step="0.01" min="0" name="delivery_charge" id="deliveryChargeInput"
                                class="form-control"
                                value="{{ old('delivery_charge', $order->delivery_charge) }}">
                            <small class="form-text text-muted">Pre-filled from order payload. Change only if needed.</small>
                        </div>
                        <div class="form-group">
                            <label>Collect preview</label>
                            <input type="text" id="collectPreview" class="form-control" value="₹{{ number_format($order->amountToCollect(), 2) }}" disabled>
                            <small class="form-text text-muted">Grand total: <strong id="grandTotalPreview">₹{{ number_format($order->grandTotal(), 2) }}</strong></small>
                        </div>
                    </div>

                    <hr>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Payment status</label>
                            <select name="payment_status" class="form-control">
                                @foreach($paymentStatuses as $status)
                                    <option value="{{ $status->value }}" @selected(old('payment_status', $order->payment_status->value) === $status->value)>{{ $status->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Order status</label>
                            <select name="order_status" class="form-control">
                                @foreach($orderStatuses as $status)
                                    <option value="{{ $status->value }}" @selected(old('order_status', $order->order_status->value) === $status->value)>{{ $status->label() }}</option>
                                @endforeach
                            </select>
                            <small class="form-text text-muted">Assigning a partner auto-sets status to Assigned when order is Pending/Packed.</small>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Delivery status</label>
                        <select name="delivery_status" class="form-control">
                            @foreach($deliveryStatuses as $status)
                                <option value="{{ $status->value }}" @selected(old('delivery_status', $order->delivery_status->value) === $status->value)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Shipping address</label>
                        <textarea name="shipping_address" class="form-control" required>{{ old('shipping_address', $order->shipping_address) }}</textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Shipping phone</label>
                            <input type="text" name="shipping_phone" class="form-control" value="{{ old('shipping_phone', $order->shipping_phone) }}">
                        </div>
                        <div class="form-group">
                            <label>Admin notes</label>
                            <input type="text" name="notes" class="form-control" value="{{ old('notes', $order->notes) }}">
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-user-check"></i> Save &amp; assign driver
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const productsTotal = {{ (float) $order->total_amount }};
    const orderPayloadKg = {{ $order->payload_kg !== null ? (float) $order->payload_kg : 'null' }};
    const isCod = {{ $order->payment_method->value === 'cod' ? 'true' : 'false' }};
    const isPaidOnline = {{ $order->payment_method->value === 'online' && $order->payment_status->value === 'paid' ? 'true' : 'false' }};
    const agents = @json($agentsJson);
    const chargeInput = document.getElementById('deliveryChargeInput');
    const grandEl = document.getElementById('grandTotalPreview');
    const collectEl = document.getElementById('collectPreview');
    const select = document.getElementById('deliveryAgentSelect');
    const detail = document.getElementById('partner-detail');
    const empty = document.getElementById('partner-empty');

    function money(n) {
        return '₹' + Number(n).toFixed(2);
    }

    function updateTotals() {
        const charge = parseFloat(chargeInput.value) || 0;
        const grand = productsTotal + charge;
        grandEl.textContent = money(grand);
        let collect = grand;
        if (!isCod && isPaidOnline) collect = charge;
        collectEl.value = money(collect);
    }

    function showPartner() {
        const id = select.value;
        if (!id || !agents[id]) {
            detail.style.display = 'none';
            empty.style.display = 'block';
            return;
        }

        const a = agents[id];
        empty.style.display = 'none';
        detail.style.display = 'block';

        document.getElementById('partner-detail-name').textContent = a.name;
        document.getElementById('partner-detail-phone').textContent = a.phone || '—';
        document.getElementById('partner-detail-vehicle-no').textContent = a.vehicle_number || '—';
        document.getElementById('partner-detail-vehicle-type').innerHTML = '<strong>' + (a.vehicle_label || 'Not set') + '</strong>';
        document.getElementById('partner-detail-max-load').innerHTML = a.max_kg != null
            ? '<strong>' + a.max_kg + ' kg</strong> <span class="text-muted">(' + (a.range_label || '') + ')</span>'
            : '<strong>—</strong>';
        document.getElementById('partner-detail-fee').innerHTML = a.flat_fee != null
            ? '<strong>' + money(a.flat_fee) + '</strong>'
            : '<strong>—</strong>';
        document.getElementById('partner-detail-guide').textContent = a.load_guide || '';

        const fitEl = document.getElementById('partner-detail-fit');
        if (a.max_kg == null || orderPayloadKg == null) {
            fitEl.innerHTML = '<span class="badge badge-gray">Unknown</span>';
        } else if (orderPayloadKg <= a.max_kg) {
            fitEl.innerHTML = '<span class="badge badge-green">Yes — can carry ' + orderPayloadKg + ' kg</span>';
        } else {
            fitEl.innerHTML = '<span class="badge badge-red">No — order ' + orderPayloadKg + ' kg exceeds max ' + a.max_kg + ' kg</span>';
        }

        // Keep order's quoted charge; don't overwrite if admin already set something.
        // Optionally sync fee to partner vehicle fee when selecting — only if charge matches old order charge is awkward.
        // User asked to SHOW charges; charge field stays order payload fee unless empty.
        if (!chargeInput.value || parseFloat(chargeInput.value) === 0) {
            if (a.flat_fee != null) {
                chargeInput.value = Number(a.flat_fee).toFixed(2);
                updateTotals();
            }
        }
    }

    select.addEventListener('change', showPartner);
    chargeInput.addEventListener('input', updateTotals);
    showPartner();
    updateTotals();
})();
</script>
@endpush
