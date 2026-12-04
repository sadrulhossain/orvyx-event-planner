<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreEventSessionRequest;
use App\Http\Requests\Api\V1\UpdateEventSessionRequest;
use App\Http\Resources\Api\V1\EventSessionResource;
use App\Models\EventSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class EventSessionController extends Controller
{
    /**
     * List Sessions
     *
     * Optional filters: `event_id`.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', EventSession::class);

        $query = EventSession::query();

        if ($request->filled('event_id')) {
            $query->where('event_id', $request->query('event_id'));
        }

        return EventSessionResource::collection($query->orderBy('starts_at')->orderBy('id')->get());
    }

    /** Show a session */
    public function show(EventSession $eventSession): EventSessionResource
    {
        Gate::authorize('view', $eventSession);

        return new EventSessionResource($eventSession);
    }

    /** Create a session */
    public function store(StoreEventSessionRequest $request): EventSessionResource
    {
        // refresh(): load the DB defaults omitted from the request.
        return new EventSessionResource(EventSession::query()->create($request->validated())->refresh());
    }

    /** Update a session (partial) */
    public function update(UpdateEventSessionRequest $request, EventSession $eventSession): EventSessionResource
    {
        $eventSession->update($request->validated());

        return new EventSessionResource($eventSession);
    }

    /** Delete a session */
    public function destroy(EventSession $eventSession): Response
    {
        Gate::authorize('delete', $eventSession);

        $eventSession->delete();

        return response()->noContent();
    }
}
