<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Event;
use App\Models\TicketType;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public view of an event. The list leaves out the description, sessions, speakers and tickets;
 * the detail (`detail` = true) adds them.
 *
 * @mixin Event
 */
class PublicEventResource extends JsonResource
{
    private readonly bool $detail;

    /** @param  bool|int  $detail  only a real `true` adds the detail: a collection passes the item's list index here */
    public function __construct($resource, bool|int $detail = false)
    {
        parent::__construct($resource);
        $this->detail = $detail === true;
    }

    /** @return array<int|string, mixed> */
    public function toArray(Request $request): array
    {
        $open = $this->status === Event::PUBLISHED && $this->ends_at->isFuture();

        return [
            'id' => $this->id,
            'type' => $this->whenLoaded('type', fn () => new EventTypeResource($this->type)),
            'title' => $this->title,
            'title_2nd' => $this->title_2nd,
            'slug' => $this->slug,
            'summary' => $this->summary,
            'summary_2nd' => $this->summary_2nd,
            'starts_at' => $this->starts_at,
            'ends_at' => $this->ends_at,
            'venue_name' => $this->venue_name,
            'venue_name_2nd' => $this->venue_name_2nd,
            'venue_address' => $this->venue_address,
            'venue_address_2nd' => $this->venue_address_2nd,
            'venue_map_url' => $this->venue_map_url,
            'image' => app(MediaService::class)->describe($this->image),
            'status' => $this->status,
            'registration_open' => $open,
            'seats_left' => $this->seatsLeft(),
            $this->mergeWhen($this->detail, fn () => [
                'description' => $this->description,
                'description_2nd' => $this->description_2nd,
                'sessions' => EventSessionResource::collection($this->sessions),
                'speakers' => SpeakerResource::collection($this->speakers),
                'gallery' => GalleryItemResource::collection($this->gallery),
                'ticket_types' => $this->ticketTypes->map(fn (TicketType $ticket) => [
                    'id' => $ticket->id,
                    'name' => $ticket->name,
                    'name_2nd' => $ticket->name_2nd,
                    'description' => $ticket->description,
                    'description_2nd' => $ticket->description_2nd,
                    'price' => $ticket->price,
                    'seats_left' => $ticket->setRelation('event', $this->resource)->seatsLeft(),
                    'on_sale' => $ticket->onSale(),
                    'sales_start_at' => $ticket->sales_start_at,
                    'sales_end_at' => $ticket->sales_end_at,
                ])->all(),
            ]),
        ];
    }
}
