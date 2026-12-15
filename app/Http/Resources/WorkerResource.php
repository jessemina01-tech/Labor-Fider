<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Public view of a worker: no email, no phone (the phone is shown only inside an accepted request). */
class WorkerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $avg = $this->resource->reviews_avg_rating ?? null;

        return [
            'id' => $this->id,
            'name' => $this->user?->name,
            'has_photo' => (bool) $this->user?->hasPhoto(),
            'location' => $this->location,
            'experience_years' => (int) $this->experience,
            'availability' => $this->availability,
            'description' => $this->description,
            'skills' => $this->whenLoaded('skills', fn () => $this->skills->map(fn ($s) => ['id' => $s->id, 'name' => $s->skill_name])->values()),
            'rating' => [
                'average' => $avg === null ? null : round((float) $avg, 2),
                'count' => (int) ($this->resource->reviews_count ?? 0),
            ],
        ];
    }
}
