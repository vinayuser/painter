@extends('admin.layout')

@section('title', 'Edit '.$rate->label.' Rate')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.delivery-rates.index') }}">Delivery Rates</a></li>
    <li class="breadcrumb-item active">{{ $rate->label }}</li>
@endsection

@section('content')
<div class="card card-primary">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-truck mr-1"></i> {{ $rate->label }}</h3>
        <div class="card-tools">
            <a href="{{ route('admin.delivery-rates.index') }}" class="btn btn-sm btn-default">Back</a>
        </div>
    </div>
    <form method="POST" action="{{ route('admin.delivery-rates.update', $rate) }}">
        @csrf
        @method('PUT')
        <div class="card-body">
            <div class="form-row">
                <div class="form-group">
                    <label>Display label <span class="text-danger">*</span></label>
                    <input type="text" name="label" class="form-control" value="{{ old('label', $rate->label) }}" required>
                </div>
                <div class="form-group">
                    <label>Flat delivery fee (₹) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" name="flat_fee" class="form-control" value="{{ old('flat_fee', $rate->flat_fee) }}" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Min load (kg) <span class="text-danger">*</span></label>
                    <input type="number" step="0.001" min="0" name="min_kg" class="form-control" value="{{ old('min_kg', $rate->min_kg) }}" required>
                </div>
                <div class="form-group">
                    <label>Max load (kg) <span class="text-danger">*</span></label>
                    <input type="number" step="0.001" min="0.001" name="max_kg" class="form-control" value="{{ old('max_kg', $rate->max_kg) }}" required>
                    <small class="form-text text-muted">Orders with payload ≤ max kg use this vehicle (first matching tier by sort order).</small>
                </div>
            </div>
            <div class="form-group">
                <label>Load guide (shown to admin / partners)</label>
                <input type="text" name="load_guide" class="form-control" value="{{ old('load_guide', $rate->load_guide) }}" placeholder="e.g. Max 2 buckets + 1 polythene">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Sort order</label>
                    <input type="number" min="0" name="sort_order" class="form-control" value="{{ old('sort_order', $rate->sort_order) }}">
                </div>
                <div class="form-group" style="display:flex;align-items:flex-end;padding-bottom:.5rem;">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" @checked(old('is_active', $rate->is_active))>
                        <label class="custom-control-label" for="is_active">Active (used for pricing)</label>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save rate</button>
            <a href="{{ route('admin.delivery-rates.index') }}" class="btn btn-default">Cancel</a>
        </div>
    </form>
</div>
@endsection
