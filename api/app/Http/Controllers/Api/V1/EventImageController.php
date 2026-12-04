<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreEventImageRequest;
use App\Http\Resources\Api\V1\EventResource;
use App\Models\Event;
use App\Services\MediaService;
use Illuminate\Support\Facades\Gate;

class EventImageController extends Controller
{
    /**
     * Upload an event cover
     *
     * Multipart field `image` (jpeg, png or webp). Replaces the current image;
     * WebP variants are generated in the background.
     */
    public function store(StoreEventImageRequest $request, Event $event, MediaService $media): EventResource
    {
        $previous = $event->image;

        $event->update(['image' => $media->store($request->file('image'), 'events')]);
        $media->delete($previous);

        return new EventResource($event);
    }

    /** Remove the event cover */
    public function destroy(Event $event, MediaService $media): EventResource
    {
        Gate::authorize('update', $event);

        $media->delete($event->image);
        $event->update(['image' => null]);

        return new EventResource($event);
    }
}
