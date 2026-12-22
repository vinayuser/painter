<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class PainterResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'bio' => $this->bio,
            'avatar_url' => $this->avatar ? Storage::disk('public')->url($this->avatar) : null,
            'experience_years' => $this->experience_years,
            'experience_text' => $this->experience_text,
            'cost_per_hour' => $this->cost_per_hour,
            'specialization' => $this->specialization,
            'is_verified' => $this->is_verified,
            'completed_jobs' => $this->when(isset($this->completed_jobs_count), $this->completed_jobs_count),
            'average_rating' => $this->when(
                array_key_exists('painter_ratings_avg_rating', $this->getAttributes()),
                fn () => $this->painter_ratings_avg_rating !== null ? round((float) $this->painter_ratings_avg_rating, 2) : null
            ),
            'ratings_count' => $this->when(isset($this->painter_ratings_count), (int) $this->painter_ratings_count),
            'recent_ratings' => PainterRatingResource::collection($this->whenLoaded('recentRatings')),
            'portfolios' => PainterPortfolioResource::collection($this->whenLoaded('portfolios')),
            'recent_works' => BookingImageResource::collection($this->whenLoaded('recentWorks')),
        ];
    }
}
