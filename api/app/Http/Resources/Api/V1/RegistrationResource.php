<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Registration */
class RegistrationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference_code' => $this->reference_code,
            'event_id' => $this->event_id,
            'event' => $this->whenLoaded('event', fn () => ['id' => $this->event->id, 'title' => $this->event->title, 'title_2nd' => $this->event->title_2nd, 'starts_at' => $this->event->starts_at]),
            'ticket_type_id' => $this->ticket_type_id,
            'ticket_type' => $this->whenLoaded('ticketType', fn () => ['id' => $this->ticketType->id, 'name' => $this->ticketType->name, 'name_2nd' => $this->ticketType->name_2nd, 'price' => $this->ticketType->price]),
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'quantity' => $this->quantity,
            'status' => $this->status,
            'checked_in_at' => $this->checked_in_at,
            'created_at' => $this->created_at,
        ];
    }
}
