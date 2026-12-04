<?php

namespace App\Http\Resources\Api\V1;

use App\Models\TicketType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TicketType */
class TicketTypeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'event_id' => $this->event_id,
            'name' => $this->name,
            'name_2nd' => $this->name_2nd,
            'description' => $this->description,
            'description_2nd' => $this->description_2nd,
            'price' => $this->price,
            'quantity' => $this->quantity,
            'seats_left' => $this->seatsLeft(),
            'sales_start_at' => $this->sales_start_at,
            'sales_end_at' => $this->sales_end_at,
            'sort_order' => $this->sort_order,
        ];
    }
}
