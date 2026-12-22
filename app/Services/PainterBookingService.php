<?php

namespace App\Services;

use App\Enums\BookingImageType;
use App\Enums\BookingStatus;
use App\Enums\WorkApprovalStatus;
use App\Models\PainterBooking;
use App\Models\PainterRating;
use App\Repositories\PainterBookingRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PainterBookingService
{
    public function __construct(
        protected PainterBookingRepository $bookingRepository,
        protected NotificationService $notifications,
    ) {}

    public function createBooking(int $customerId, array $data, array $referenceImages = []): PainterBooking
    {
        $booking = $this->bookingRepository->create([
            'booking_number' => 'BK-'.strtoupper(Str::random(10)),
            'customer_id' => $customerId,
            'painter_id' => $data['painter_id'],
            'booking_date' => $data['booking_date'],
            'booking_time' => $data['booking_time'],
            'address' => $data['address'],
            'notes' => $data['notes'] ?? null,
            'status' => BookingStatus::Assigned,
        ]);

        foreach ($referenceImages as $image) {
            $this->storeImage($booking, $image, BookingImageType::Reference);
        }

        $booking = $booking->load(['images', 'painter', 'customer']);
        $this->notifications->bookingCreated($booking);

        return $booking;
    }

    public function uploadBeforeImages(PainterBooking $booking, array $files, ?string $workNotes = null): PainterBooking
    {
        $started = false;

        $booking = DB::transaction(function () use ($booking, $files, $workNotes, &$started) {
            $locked = PainterBooking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->isWorkSubmitted()) {
                throw new \RuntimeException('Work has already been submitted and cannot be resubmitted.');
            }

            if (! in_array($locked->status, [BookingStatus::Accepted, BookingStatus::InProgress], true)) {
                throw new \RuntimeException('Before images can only be uploaded for accepted or in-progress bookings.');
            }

            if ($locked->images()->where('type', BookingImageType::Before)->exists()) {
                throw new \RuntimeException('Before images have already been uploaded for this booking.');
            }

            foreach ($files as $image) {
                $this->storeImage($locked, $image, BookingImageType::Before);
            }

            $updates = [];
            if ($locked->status === BookingStatus::Accepted) {
                $updates['status'] = BookingStatus::InProgress;
                $started = true;
            }
            if ($workNotes) {
                $updates['notes'] = trim(($locked->notes ? $locked->notes."\n" : '').'Before work: '.$workNotes);
            }

            if ($updates !== []) {
                $locked->update($updates);
            }

            return $locked->fresh(['customer', 'painter', 'images', 'rating']);
        });

        if ($started) {
            $this->notifications->bookingStarted($booking);
        }

        return $booking;
    }

    public function uploadAfterImagesAndComplete(PainterBooking $booking, array $files, ?string $completionNotes = null): PainterBooking
    {
        $booking = DB::transaction(function () use ($booking, $files, $completionNotes) {
            $locked = PainterBooking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->isWorkSubmitted() || $locked->images()->where('type', BookingImageType::After)->exists()) {
                throw new \RuntimeException('Work has already been submitted and cannot be resubmitted.');
            }

            if ($locked->status !== BookingStatus::InProgress) {
                throw new \RuntimeException('After images can only be uploaded when work is in progress.');
            }

            if (! $locked->images()->where('type', BookingImageType::Before)->exists()) {
                throw new \RuntimeException('Upload before images first.');
            }

            if (empty($files)) {
                throw new \RuntimeException('At least one after image is required.');
            }

            foreach ($files as $image) {
                $this->storeImage($locked, $image, BookingImageType::After);
            }

            $now = now();
            $locked->update([
                'status' => BookingStatus::Completed,
                'work_approval_status' => WorkApprovalStatus::Pending,
                'completion_notes' => $completionNotes,
                'completed_at' => $now,
                'work_submitted_at' => $now,
            ]);

            return $locked->fresh(['customer', 'painter', 'images', 'rating']);
        });

        $this->notifications->bookingCompleted($booking);

        return $booking;
    }

    public function completeWithImages(
        PainterBooking $booking,
        array $beforeFiles,
        array $afterFiles,
        ?string $completionNotes = null,
    ): PainterBooking {
        $booking = DB::transaction(function () use ($booking, $beforeFiles, $afterFiles, $completionNotes) {
            $locked = PainterBooking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->isWorkSubmitted() || $locked->images()->where('type', BookingImageType::After)->exists()) {
                throw new \RuntimeException('Work has already been submitted and cannot be resubmitted.');
            }

            if ($locked->status !== BookingStatus::InProgress) {
                throw new \RuntimeException('Booking must be in progress to complete work.');
            }

            if (empty($afterFiles)) {
                throw new \RuntimeException('At least one after image is required.');
            }

            $hasBefore = ! empty($beforeFiles)
                || $locked->images()->where('type', BookingImageType::Before)->exists();

            if (! $hasBefore) {
                throw new \RuntimeException('At least one before image is required.');
            }

            foreach ($beforeFiles as $image) {
                $this->storeImage($locked, $image, BookingImageType::Before);
            }

            foreach ($afterFiles as $image) {
                $this->storeImage($locked, $image, BookingImageType::After);
            }

            $now = now();
            $locked->update([
                'status' => BookingStatus::Completed,
                'work_approval_status' => WorkApprovalStatus::Pending,
                'completion_notes' => $completionNotes,
                'completed_at' => $now,
                'work_submitted_at' => $now,
            ]);

            return $locked->fresh(['customer', 'painter', 'images', 'rating']);
        });

        $this->notifications->bookingCompleted($booking);

        return $booking;
    }

    public function rateBooking(
        PainterBooking $booking,
        int $customerId,
        int $rating,
        ?string $review = null,
    ): PainterRating {
        if ($booking->customer_id !== $customerId) {
            throw new \RuntimeException('You can only rate your own booking.');
        }

        if (! $booking->painter_id) {
            throw new \RuntimeException('No painter is assigned to this booking.');
        }

        if (! $booking->isWorkApproved()) {
            throw new \RuntimeException('You can only rate work after it is completed and approved by admin.');
        }

        if ($booking->rating()->exists()) {
            throw new \RuntimeException('You have already rated this booking.');
        }

        return PainterRating::create([
            'booking_id' => $booking->id,
            'customer_id' => $customerId,
            'painter_id' => $booking->painter_id,
            'rating' => $rating,
            'review' => $review,
        ]);
    }
    
    protected function storeImage(
            PainterBooking $booking,
            UploadedFile $file,
            BookingImageType|string $type
        ): void {
            $typeValue = $type instanceof BookingImageType ? $type->value : $type;

            $path = $file->store("bookings/{$booking->id}", 'public');

            $booking->images()->create([
                'image_path' => $path,
                'type' => $typeValue,
            ]);
    }
}
