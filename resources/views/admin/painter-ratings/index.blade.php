@extends('admin.layout')

@section('title', 'Painter Ratings')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-star mr-1"></i> Painter Ratings</h3>
    </div>
    <div class="card-body">
        <form method="GET" class="filter-bar">
            <select name="rating" class="form-control form-control-sm" style="width:auto;">
                <option value="">All Stars</option>
                @for($i = 5; $i >= 1; $i--)
                    <option value="{{ $i }}" @selected((int) request('rating') === $i)>{{ $i }} Star{{ $i > 1 ? 's' : '' }}</option>
                @endfor
            </select>
            <button type="submit" class="btn btn-sm btn-secondary">Filter</button>
        </form>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Booking #</th>
                        <th>Painter</th>
                        <th>Customer</th>
                        <th>Rating</th>
                        <th>Review</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($ratings as $item)
                        <tr>
                            <td>
                                @if($item->booking)
                                    <a href="{{ route('admin.bookings.show', $item->booking) }}">{{ $item->booking->booking_number }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $item->painter->name ?? '—' }}</td>
                            <td>{{ $item->customer->name ?? '—' }}</td>
                            <td><span class="badge badge-yellow">{{ $item->rating }} / 5</span></td>
                            <td>{{ $item->review ?: '—' }}</td>
                            <td>{{ $item->created_at?->copy()->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td>
                            <td class="actions">
                                <form method="POST" action="{{ route('admin.painter-ratings.destroy', $item) }}" onsubmit="return confirm('Delete this rating?');" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-xs btn-danger"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted">No ratings yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer">{{ $ratings->withQueryString()->links() }}</div>
</div>
@endsection
