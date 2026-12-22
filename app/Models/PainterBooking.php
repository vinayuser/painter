<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\WorkApprovalStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'booking_number', 'customer_id', 'painter_id', 'booking_date', 'booking_time',
    'address', 'notes', 'completion_notes', 'status', 'work_approval_status',
    'completed_at', 'work_submitted_at', 'work_approved_at', 'work_approved_by',
])]
class PainterBooking extends Model
{
    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'booking_time' => 'datetime:H:i',
            'status' => BookingStatus::class,
            'work_approval_status' => WorkApprovalStatus::class,
            'completed_at' => 'datetime',
            'work_submitted_at' => 'datetime',
            'work_approved_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function painter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'painter_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(BookingImage::class);
    }

    public function rating(): HasOne
    {
        return $this->hasOne(PainterRating::class, 'booking_id');
    }

    public function workApprovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'work_approved_by');
    }

    public function isWorkSubmitted(): bool
    {
        return $this->work_submitted_at !== null || $this->status === BookingStatus::Completed;
    }

    public function isWorkApproved(): bool
    {
        return $this->status === BookingStatus::Completed
            && $this->work_approval_status === WorkApprovalStatus::Approved;
    }
}
