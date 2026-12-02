@extends('admin.layout')

@section('title', 'Delivery Rates')

@section('breadcrumb')
    <li class="breadcrumb-item active">Delivery Rates</li>
@endsection

@section('content')
<div class="page-header">
    <div>
        <h1 class="mb-0"><i class="fas fa-rupee-sign mr-1"></i> Delivery Rates by Vehicle</h1>
        <p class="text-muted mb-0 mt-1">Flat fee charged to the customer (cash on delivery) based on order load (kg).</p>
    </div>
    <a href="{{ route('admin.delivery-agents.index') }}" class="btn btn-default btn-sm">
        <i class="fas fa-shipping-fast"></i> Delivery Partners
    </a>
</div>

<div class="card">
    <div class="card-body p-0 table-responsive">
        <table class="table table-striped table-hover mb-0">
            <thead>
                <tr>
                    <th>Vehicle</th>
                    <th>Load range</th>
                    <th>Flat fee</th>
                    <th>Load guide</th>
                    <th>Active</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rates as $rate)
                    <tr>
                        <td>
                            <strong>{{ $rate->label }}</strong>
                            <div class="text-muted text-sm">{{ $rate->vehicle_type->value }}</div>
                        </td>
                        <td>{{ $rate->rangeLabel() }}</td>
                        <td><strong class="text-success">₹{{ number_format($rate->flat_fee, 2) }}</strong></td>
                        <td class="text-sm text-muted">{{ $rate->load_guide ?? '—' }}</td>
                        <td>
                            @if($rate->is_active)
                                <span class="badge badge-green">Yes</span>
                            @else
                                <span class="badge badge-red">No</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <a href="{{ route('admin.delivery-rates.edit', $rate) }}" class="btn btn-xs btn-primary">
                                <i class="fas fa-edit"></i> Edit price
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">No delivery vehicle rates configured.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
