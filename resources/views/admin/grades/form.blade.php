@extends('admin.layout')

@section('title', $grade->exists ? 'Edit Grade' : 'Add Grade')

@section('content')
<div class="page-header">
    <h1>{{ $grade->exists ? 'Edit Grade' : 'Add Grade' }}</h1>
    <a href="{{ route('admin.grades.index') }}" class="btn btn-secondary">Back</a>
</div>

<div class="card" style="max-width:560px;">
    <form method="POST" action="{{ $grade->exists ? route('admin.grades.update', $grade) : route('admin.grades.store') }}">
        @csrf
        @if($grade->exists) @method('PUT') @endif
        <div class="card-body">
            <div class="form-group">
                <label>Name</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $grade->name) }}" required placeholder="e.g. Premium">
            </div>
            <div class="form-group">
                <label>Slug (optional)</label>
                <input type="text" name="slug" class="form-control" value="{{ old('slug', $grade->slug) }}">
            </div>
            <div class="form-group">
                <label>Sort order</label>
                <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', $grade->sort_order ?? 0) }}" min="0">
            </div>
            <div class="form-group mb-0">
                <label class="checkbox-label">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $grade->is_active ?? true))>
                    Active
                </label>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary">Save</button>
        </div>
    </form>
</div>
@endsection
