<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Enums\WorkApprovalStatus;
use App\Http\Controllers\Controller;
use App\Models\PainterBooking;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PainterBookingController extends Controller
{
    public function index(Request $request): View
    {
        $bookings = PainterBooking::query()
            ->with(['customer', 'painter', 'rating'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->work_approval_status, fn ($q, $w) => $q->where('work_approval_status', $w))
            ->latest()
            ->paginate(15);

        return view('admin.bookings.index', compact('bookings'));
    }

    public function show(PainterBooking $booking): View
    {
        $booking->load(['customer', 'painter', 'images', 'rating.customer', 'workApprovedBy']);

        return view('admin.bookings.show', compact('booking'));
    }

    public function approveWork(PainterBooking $booking): RedirectResponse
    {
        if ($booking->status !== BookingStatus::Completed) {
            return back()->with('error', 'Only completed bookings can be approved.');
        }

        $booking->update([
            'work_approval_status' => WorkApprovalStatus::Approved,
            'work_approved_at' => now(),
            'work_approved_by' => auth('web')->id(),
        ]);

        return back()->with('success', 'Painter work approved. It is now visible to customers.');
    }

    public function rejectWork(PainterBooking $booking): RedirectResponse
    {
        if ($booking->status !== BookingStatus::Completed) {
            return back()->with('error', 'Only completed bookings can be rejected.');
        }

        $booking->update([
            'work_approval_status' => WorkApprovalStatus::Rejected,
            'work_approved_at' => now(),
            'work_approved_by' => auth('web')->id(),
        ]);

        return back()->with('success', 'Painter work rejected. It will not be shown to customers.');
    }

    public function edit(PainterBooking $booking): View
    {
        $booking->load(['customer', 'painter', 'images']);

        return view('admin.bookings.form', [
            'booking' => $booking,
            'painters' => User::query()->where('role', UserRole::Painter)->where('is_active', true)->get(),
            'statuses' => BookingStatus::cases(),
        ]);
    }

    public function update(Request $request, PainterBooking $booking): RedirectResponse
    {
        $data = $request->validate([
            'painter_id' => ['nullable', 'exists:users,id'],
            'status' => ['required', Rule::in(array_column(BookingStatus::cases(), 'value'))],
            'booking_date' => ['required', 'date'],
            'booking_time' => ['required'],
            'address' => ['required', 'string'],
            'notes' => ['nullable', 'string'],
            'completion_notes' => ['nullable', 'string'],
        ]);

        if ($booking->isWorkSubmitted() && $data['status'] === BookingStatus::InProgress->value) {
            return back()->with('error', 'Submitted work cannot be moved back to In Progress.');
        }

        if ($data['status'] === BookingStatus::Completed->value && ! $booking->completed_at) {
            $data['completed_at'] = now();
        }

        $booking->update($data);

        return redirect()->route('admin.bookings.index')->with('success', 'Booking updated successfully.');
    }
}
