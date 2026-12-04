<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Event;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Event */
class EventResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'event_type_id' => $this->event_type_id,
            'type' => $this->whenLoaded('type', fn () => new EventTypeResource($this->type)),
            'title' => $this->title,
            'title_2nd' => $this->title_2nd,
            'slug' => $this->slug,
            'summary' => $this->summary,
            'summary_2nd' => $this->summary_2nd,
            'description' => $this->description,
            'description_2nd' => $this->description_2nd,
            'starts_at' => $this->starts_at,
            'ends_at' => $this->ends_at,
            'venue_name' => $this->venue_name,
            'venue_name_2nd' => $this->venue_name_2nd,
            'venue_address' => $this->venue_address,
            'venue_address_2nd' => $this->venue_address_2nd,
            'venue_map_url' => $this->venue_map_url,
            'capacity' => $this->capacity,
            'seats_taken' => (int) ($this->seats_taken ?? $this->seatsTaken()),
            'seats_left' => max(0, $this->capacity - (int) ($this->seats_taken ?? $this->seatsTaken())),
            'image' => app(MediaService::class)->describe($this->image),
            'status' => $this->status,
            'updated_at' => $this->updated_at,
        ];
    }
}
