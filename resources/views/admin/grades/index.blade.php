@extends('admin.layout')

@section('title', 'Product Grades')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-layer-group mr-1"></i> Product Grades</h3>
        <div class="card-tools">
            <a href="{{ route('admin.grades.create') }}" class="btn btn-sm btn-primary"><i class="fas fa-plus"></i> Add Grade</a>
            <a href="{{ route('admin.commission-rates.index') }}" class="btn btn-sm btn-default">Commission rates</a>
        </div>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-striped mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Slug</th>
                    <th>Sort</th>
                    <th>Active</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($grades as $grade)
                    <tr>
                        <td>{{ $grade->name }}</td>
                        <td><code>{{ $grade->slug }}</code></td>
                        <td>{{ $grade->sort_order }}</td>
                        <td>{{ $grade->is_active ? 'Yes' : 'No' }}</td>
                        <td class="actions">
                            <a href="{{ route('admin.grades.edit', $grade) }}" class="btn btn-xs btn-default"><i class="fas fa-edit"></i></a>
                            <form action="{{ route('admin.grades.destroy', $grade) }}" method="POST" onsubmit="return confirm('Delete this grade?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-xs btn-danger"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No grades yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $grades->links() }}</div>
</div>
@endsection
