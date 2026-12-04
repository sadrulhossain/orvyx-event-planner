<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreEventTypeRequest;
use App\Http\Requests\Api\V1\UpdateEventTypeRequest;
use App\Http\Resources\Api\V1\EventTypeResource;
use App\Models\EventType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class EventTypeController extends Controller
{
    /**
     * List Event types
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', EventType::class);

        $query = EventType::query();

        return EventTypeResource::collection($query->orderBy('sort_order')->orderBy('id')->get());
    }

    /** Show a event type */
    public function show(EventType $eventType): EventTypeResource
    {
        Gate::authorize('view', $eventType);

        return new EventTypeResource($eventType);
    }

    /** Create a event type */
    public function store(StoreEventTypeRequest $request): EventTypeResource
    {
        // refresh(): load the DB defaults omitted from the request.
        return new EventTypeResource(EventType::query()->create($request->validated())->refresh());
    }

    /** Update a event type (partial) */
    public function update(UpdateEventTypeRequest $request, EventType $eventType): EventTypeResource
    {
        $eventType->update($request->validated());

        return new EventTypeResource($eventType);
    }

    /** Delete a event type */
    public function destroy(EventType $eventType): Response
    {
        Gate::authorize('delete', $eventType);

        if ($eventType->events()->exists()) {
            throw ValidationException::withMessages(['event_type' => 'This event type is used by events and cannot be deleted.']);
        }

        $eventType->delete();

        return response()->noContent();
    }
}
