<?php

namespace App\Http\Resources\Api\V1;

use App\Models\EventSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin EventSession */
class EventSessionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'event_id' => $this->event_id,
            'speaker_id' => $this->speaker_id,
            'title' => $this->title,
            'title_2nd' => $this->title_2nd,
            'description' => $this->description,
            'description_2nd' => $this->description_2nd,
            'starts_at' => $this->starts_at,
            'ends_at' => $this->ends_at,
            'room' => $this->room,
            'room_2nd' => $this->room_2nd,
        ];
    }
}
