<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreEventRequest;
use App\Http\Requests\Api\V1\UpdateEventRequest;
use App\Http\Resources\Api\V1\EventResource;
use App\Models\Event;
use App\Models\Registration;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class EventController extends Controller
{
    /**
     * List Events
     *
     * Optional filters: `event_type_id`, `status`.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Event::class);

        $query = Event::query()->with('type')->withSum(['registrations as seats_taken' => fn ($q) => $q->whereIn('status', Registration::ACTIVE)], 'quantity');

        if ($request->filled('event_type_id')) {
            $query->where('event_type_id', $request->query('event_type_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        return EventResource::collection($query->orderByDesc('starts_at')->orderBy('id')->get());
    }

    /** Show a event */
    public function show(Event $event): EventResource
    {
        Gate::authorize('view', $event);

        return new EventResource($event->load('type'));
    }

    /** Create a event */
    public function store(StoreEventRequest $request): EventResource
    {
        // refresh(): load the DB defaults omitted from the request.
        return new EventResource(Event::query()->create($request->validated())->refresh()->load('type'));
    }

    /** Update a event (partial) */
    public function update(UpdateEventRequest $request, Event $event): EventResource
    {
        $event->update($request->validated());

        return new EventResource($event->load('type'));
    }

    /** Delete a event */
    public function destroy(Event $event, MediaService $media): Response
    {
        Gate::authorize('delete', $event);

        if ($event->registrations()->exists()) {
            throw ValidationException::withMessages(['event' => 'This event has registrations. Close it instead of deleting it.']);
        }

        $media->delete($event->image);
        $event->delete();

        return response()->noContent();
    }
}
