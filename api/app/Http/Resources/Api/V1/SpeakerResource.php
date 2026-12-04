<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Speaker;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Speaker */
class SpeakerResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'event_id' => $this->event_id,
            'name' => $this->name,
            'name_2nd' => $this->name_2nd,
            'role' => $this->role,
            'role_2nd' => $this->role_2nd,
            'bio' => $this->bio,
            'bio_2nd' => $this->bio_2nd,
            'image' => app(MediaService::class)->describe($this->image),
            'sort_order' => $this->sort_order,
        ];
    }
}
