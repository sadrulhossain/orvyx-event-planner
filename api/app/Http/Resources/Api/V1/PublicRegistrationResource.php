<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What the registrant gets back: no more than they just submitted, plus the reference code.
 *
 * @mixin Registration
 */
class PublicRegistrationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'reference_code' => $this->reference_code,
            'status' => $this->status,
            'name' => $this->name,
            'quantity' => $this->quantity,
            'event' => ['title' => $this->event->title, 'title_2nd' => $this->event->title_2nd, 'slug' => $this->event->slug, 'starts_at' => $this->event->starts_at],
            'ticket_type' => ['name' => $this->ticketType->name, 'name_2nd' => $this->ticketType->name_2nd, 'price' => $this->ticketType->price],
        ];
    }
}
