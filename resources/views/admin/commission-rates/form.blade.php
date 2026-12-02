@extends('admin.layout')

@section('title', $rate->exists ? 'Edit Commission Rate' : 'Add Commission Rate')

@section('content')
<div class="page-header">
    <h1>{{ $rate->exists ? 'Edit Commission Rate' : 'Add Commission Rate' }}</h1>
    <a href="{{ route('admin.commission-rates.index') }}" class="btn btn-secondary">Back</a>
</div>

<div class="card" style="max-width:560px;">
    <form method="POST" action="{{ $rate->exists ? route('admin.commission-rates.update', $rate) : route('admin.commission-rates.store') }}">
        @csrf
        @if($rate->exists) @method('PUT') @endif
        <div class="card-body">
            <div class="form-group">
                <label>Category type</label>
                <select name="category_type" class="form-control" required>
                    @foreach($types as $type)
                        <option value="{{ $type->value }}" @selected(old('category_type', $rate->category_type?->value) === $type->value)>
                            {{ $type->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label>Grade</label>
                <select name="grade_id" class="form-control" required>
                    <option value="">Select grade</option>
                    @foreach($grades as $grade)
                        <option value="{{ $grade->id }}" @selected(old('grade_id', $rate->grade_id) == $grade->id)>{{ $grade->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group mb-0">
                <label>Admin commission %</label>
                <input type="number" step="0.01" min="0" max="100" name="commission_percent" class="form-control"
                       value="{{ old('commission_percent', $rate->commission_percent) }}" required>
                <small class="text-muted">Vendor keeps (100 − this %) of the product line subtotal.</small>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary">Save</button>
        </div>
    </form>
</div>
@endsection
