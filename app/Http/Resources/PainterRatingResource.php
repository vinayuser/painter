<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PainterRatingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'booking_id' => $this->booking_id,
            'painter_id' => $this->painter_id,
            'customer_id' => $this->customer_id,
            'rating' => (int) $this->rating,
            'review' => $this->review,
            'customer' => $this->whenLoaded('customer', fn () => [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
            ]),
            'created_at' => $this->created_at?->toISOString(),
            'created_at_ist' => $this->created_at
                ? $this->created_at->copy()->timezone('Asia/Kolkata')->format('d M Y, h:i A')
                : null,
        ];
    }
}
