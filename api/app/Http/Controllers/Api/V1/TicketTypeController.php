<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreTicketTypeRequest;
use App\Http\Requests\Api\V1\UpdateTicketTypeRequest;
use App\Http\Resources\Api\V1\TicketTypeResource;
use App\Models\TicketType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TicketTypeController extends Controller
{
    /**
     * List Ticket types
     *
     * Optional filters: `event_id`.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', TicketType::class);

        $query = TicketType::query();

        if ($request->filled('event_id')) {
            $query->where('event_id', $request->query('event_id'));
        }

        return TicketTypeResource::collection($query->orderBy('sort_order')->orderBy('id')->get());
    }

    /** Show a ticket type */
    public function show(TicketType $ticketType): TicketTypeResource
    {
        Gate::authorize('view', $ticketType);

        return new TicketTypeResource($ticketType);
    }

    /** Create a ticket type */
    public function store(StoreTicketTypeRequest $request): TicketTypeResource
    {
        // refresh(): load the DB defaults omitted from the request.
        return new TicketTypeResource(TicketType::query()->create($request->validated())->refresh());
    }

    /** Update a ticket type (partial) */
    public function update(UpdateTicketTypeRequest $request, TicketType $ticketType): TicketTypeResource
    {
        $ticketType->update($request->validated());

        return new TicketTypeResource($ticketType);
    }

    /** Delete a ticket type */
    public function destroy(TicketType $ticketType): Response
    {
        Gate::authorize('delete', $ticketType);

        if ($ticketType->registrations()->exists()) {
            throw ValidationException::withMessages(['ticket_type' => 'This ticket type has registrations and cannot be deleted.']);
        }

        $ticketType->delete();

        return response()->noContent();
    }
}
