@extends('admin.layout')

@section('title', 'Commission Rates')

@section('content')
<div class="page-header">
    <div>
        <h1 class="mb-0"><i class="fas fa-percent mr-1"></i> Commission Rates</h1>
        <p class="text-muted mb-0 mt-1">Admin cut % by category type (A/B/C) and product grade.</p>
    </div>
    <div>
        <a href="{{ route('admin.grades.index') }}" class="btn btn-default btn-sm">Manage grades</a>
        <a href="{{ route('admin.commission-rates.create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Add rate</a>
    </div>
</div>

<div class="row">
    @foreach($types as $type)
        <div class="col-md-4">
            <div class="card card-outline card-primary">
                <div class="card-header">
                    <h3 class="card-title">{{ $type->shortLabel() }}</h3>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Grade</th><th>Admin %</th></tr></thead>
                        <tbody>
                            @php $typeRates = $rates->get($type->value, collect()); @endphp
                            @forelse($typeRates as $rate)
                                <tr>
                                    <td>{{ $rate->grade?->name }}</td>
                                    <td><strong>{{ number_format($rate->commission_percent, 2) }}%</strong></td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="text-muted text-center">No rates</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card">
    <div class="card-header"><h3 class="card-title">All rates</h3></div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-striped mb-0">
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Grade</th>
                    <th>Commission %</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($allRates as $rate)
                    <tr>
                        <td>{{ $rate->category_type->shortLabel() }}</td>
                        <td>{{ $rate->grade?->name }}</td>
                        <td>{{ number_format($rate->commission_percent, 2) }}%</td>
                        <td class="actions">
                            <a href="{{ route('admin.commission-rates.edit', $rate) }}" class="btn btn-xs btn-default"><i class="fas fa-edit"></i></a>
                            <form action="{{ route('admin.commission-rates.destroy', $rate) }}" method="POST" onsubmit="return confirm('Delete this rate?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-xs btn-danger"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">No rates configured.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $allRates->links() }}</div>
</div>
@endsection
