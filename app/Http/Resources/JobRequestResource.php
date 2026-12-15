<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JobRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewer = $request->user();
        $accepted = in_array($this->status, ['accepted', 'in_progress', 'completed'], true);

        return [
            'id' => $this->id,
            'status' => $this->status,
            'service' => $this->whenLoaded('skill', fn () => $this->skill ? ['id' => $this->skill->id, 'name' => $this->skill->skill_name] : null),
            'description' => $this->description,
            'location' => $this->location,
            'preferred_date' => $this->preferred_date?->toDateString(),
            'worker_note' => $this->worker_note,                       // reason when rejected / message when accepted
            'responded_at' => $this->responded_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'customer' => $this->whenLoaded('customer', fn () => ['id' => $this->customer->id, 'name' => $this->customer->name]),
            'worker' => $this->whenLoaded('worker', fn () => [
                'id' => $this->worker->id,
                'name' => $this->worker->user?->name,
                // same privacy rule as the website: only that request's customer, and only after it was accepted
                'phone' => ($accepted && $viewer && (int) $viewer->id === (int) $this->customer_id) ? $this->worker->phone : null,
            ]),
        ];
    }
}
