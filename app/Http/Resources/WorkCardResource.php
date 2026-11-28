<?php

namespace App\Http\Resources;

use App\Models\Work;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Obra em listagens (catálogo, home, obras do produtor).
 *
 * @mixin Work
 */
class WorkCardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'url' => route('works.show', $this->resource),
            'cover' => $this->coverUrl(400),
            'status' => $this->status->value,
            'statusLabel' => $this->status->label(),
            'ageRating' => $this->age_rating,
            'style' => $this->relationLoaded('style') ? $this->style?->name : null,
            'ratingAvg' => $this->rating_avg,
            'ratingCount' => $this->rating_count,
        ];
    }
}
