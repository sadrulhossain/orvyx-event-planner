<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreRegistrationRequest;
use App\Http\Resources\Api\V1\EventTypeResource;
use App\Http\Resources\Api\V1\PublicEventResource;
use App\Http\Resources\Api\V1\PublicRegistrationResource;
use App\Models\Event;
use App\Models\EventType;
use App\Services\RegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PublicEventController extends Controller
{
    /**
     * List event types (public)
     *
     * Ordered by `sort_order`. No authentication.
     */
    public function types(): AnonymousResourceCollection
    {
        return EventTypeResource::collection(EventType::query()->orderBy('sort_order')->orderBy('id')->get());
    }

    /**
     * List events (public)
     *
     * Published and closed events with remaining seats, 12 per page. Filters: `type` (event type slug),
     * `when` = `upcoming` (default order: soonest first) or `past` (latest first). No authentication.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Event::query()->public()->with('type');

        if ($request->filled('type')) {
            $query->whereHas('type', fn ($q) => $q->where('slug', $request->query('type')));
        }

        if ($request->query('when') === 'past') {
            $query->where('ends_at', '<', now())->orderByDesc('starts_at');
        } else {
            $query->where('ends_at', '>=', now())->orderBy('starts_at');
        }

        return PublicEventResource::collection($query->paginate(12));
    }

    /**
     * Show an event (public)
     *
     * One published or closed event by slug, with its sessions, speakers and ticket types. A draft answers 404.
     */
    public function show(string $slug): PublicEventResource
    {
        $event = Event::query()->public()->where('slug', $slug)->with(['type', 'sessions', 'speakers', 'ticketTypes'])->firstOrFail();

        return new PublicEventResource($event, detail: true);
    }

    /**
     * Register for an event (public)
     *
     * Books tickets of one ticket type. Free tickets are confirmed at once; paid tickets stay `pending`
     * until the organiser confirms the payment. Answers 422 with `quantity` when too few tickets are left.
     * Keep the returned `reference_code`.
     */
    public function register(StoreRegistrationRequest $request, string $slug, RegistrationService $service): JsonResponse
    {
        $event = Event::query()->public()->where('slug', $slug)->firstOrFail();

        $registration = $service->register($event, $request->safe()->only(['ticket_type_id', 'name', 'phone', 'email', 'quantity']));

        return (new PublicRegistrationResource($registration->load(['event', 'ticketType'])))->response()->setStatusCode(201);
    }
}
