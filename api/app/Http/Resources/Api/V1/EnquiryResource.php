<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Enquiry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Enquiry */
class EnquiryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'event_type_id' => $this->event_type_id,
            'type' => $this->whenLoaded('type', fn () => $this->type ? new EventTypeResource($this->type) : null),
            'event_date' => $this->event_date?->toDateString(),
            'guests' => $this->guests,
            'budget' => $this->budget,
            'message' => $this->message,
            'status' => $this->status,
            'created_at' => $this->created_at,
        ];
    }
}
