@extends('admin.layout')

@section('title', $booking->booking_number)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.bookings.index') }}">Bookings</a></li>
    <li class="breadcrumb-item active">{{ $booking->booking_number }}</li>
@endsection

@section('content')
<div class="page-header">
    <h1>Booking {{ $booking->booking_number }}</h1>
    <div>
        @if($booking->status === \App\Enums\BookingStatus::Completed && $booking->work_approval_status !== \App\Enums\WorkApprovalStatus::Approved)
            <form method="POST" action="{{ route('admin.bookings.approve-work', $booking) }}" style="display:inline;">
                @csrf
                <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-check"></i> Approve Work</button>
            </form>
        @endif
        @if($booking->status === \App\Enums\BookingStatus::Completed && $booking->work_approval_status !== \App\Enums\WorkApprovalStatus::Rejected)
            <form method="POST" action="{{ route('admin.bookings.reject-work', $booking) }}" style="display:inline;" onsubmit="return confirm('Reject this painter work?');">
                @csrf
                <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-times"></i> Reject Work</button>
            </form>
        @endif
        <a href="{{ route('admin.bookings.edit', $booking) }}" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i> Manage</a>
        <a href="{{ route('admin.bookings.index') }}" class="btn btn-sm btn-default">Back</a>
    </div>
</div>

<div class="row">
    <div class="col-md-5">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Booking Details</h3></div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-5">Status</dt><dd class="col-7"><span class="badge badge-yellow">{{ $booking->status->label() }}</span></dd>
                    @if($booking->status === \App\Enums\BookingStatus::Completed)
                        <dt class="col-5">Work Approval</dt>
                        <dd class="col-7">
                            <span class="badge {{ $booking->work_approval_status === \App\Enums\WorkApprovalStatus::Approved ? 'badge-success' : ($booking->work_approval_status === \App\Enums\WorkApprovalStatus::Rejected ? 'badge-danger' : 'badge-warning') }}">
                                {{ $booking->work_approval_status?->label() ?? 'Pending Approval' }}
                            </span>
                            @if($booking->work_approved_at)
                                <div class="small text-muted mt-1">{{ $booking->work_approved_at->copy()->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</div>
                            @endif
                        </dd>
                    @endif
                    <dt class="col-5">Date</dt><dd class="col-7">{{ $booking->booking_date->format('d M Y') }}</dd>
                    <dt class="col-5">Time</dt><dd class="col-7">{{ $booking->booking_time }}</dd>
                    <dt class="col-5">Customer</dt><dd class="col-7"><a href="{{ route('admin.customers.show', $booking->customer) }}">{{ $booking->customer->name }}</a></dd>
                    <dt class="col-5">Painter</dt><dd class="col-7">
                        @if($booking->painter)
                            <a href="{{ route('admin.painters.show', $booking->painter) }}">{{ $booking->painter->name }}</a>
                        @else <span class="text-muted">Not assigned</span> @endif
                    </dd>
                    <dt class="col-5">Address</dt><dd class="col-7">{{ $booking->address }}</dd>
                    @if($booking->notes)<dt class="col-5">Notes</dt><dd class="col-7">{{ $booking->notes }}</dd>@endif
                    @if($booking->completion_notes)<dt class="col-5">Completion</dt><dd class="col-7">{{ $booking->completion_notes }}</dd>@endif
                    @if($booking->completed_at)<dt class="col-5">Completed</dt><dd class="col-7">{{ $booking->completed_at->format('d M Y, H:i') }}</dd>@endif
                </dl>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-images mr-1"></i> Work Images</h3></div>
            <div class="card-body">
                @if($booking->images->isEmpty())
                    <p class="text-muted text-center mb-0">No images uploaded yet.</p>
                @else
                    <div class="row">
                        @foreach($booking->images as $image)
                            <div class="col-6 col-md-4 mb-3 text-center">
                                <a href="{{ asset('storage/'.$image->image_path) }}" target="_blank">
                                    <img src="{{ asset('storage/'.$image->image_path) }}" class="img-fluid rounded border" style="height:120px;width:100%;object-fit:cover;" alt="">
                                </a>
                                <span class="badge badge-gray mt-1">{{ $image->type->label() }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        @if($booking->rating)
            <div class="card mt-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title"><i class="fas fa-star mr-1"></i> Customer Rating</h3>
                    <form method="POST" action="{{ route('admin.painter-ratings.destroy', $booking->rating) }}" onsubmit="return confirm('Delete this rating?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-xs btn-danger"><i class="fas fa-trash"></i> Delete Rating</button>
                    </form>
                </div>
                <div class="card-body">
                    <p class="mb-1"><strong>Rating:</strong> <span class="badge badge-yellow">{{ $booking->rating->rating }} / 5</span></p>
                    <p class="mb-0"><strong>Review:</strong> {{ $booking->rating->review ?: 'No comment' }}</p>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
