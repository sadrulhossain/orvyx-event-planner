<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreSpeakerRequest;
use App\Http\Requests\Api\V1\UpdateSpeakerRequest;
use App\Http\Resources\Api\V1\SpeakerResource;
use App\Models\Speaker;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class SpeakerController extends Controller
{
    /**
     * List Speakers
     *
     * Optional filters: `event_id`.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Speaker::class);

        $query = Speaker::query();

        if ($request->filled('event_id')) {
            $query->where('event_id', $request->query('event_id'));
        }

        return SpeakerResource::collection($query->orderBy('sort_order')->orderBy('id')->get());
    }

    /** Show a speaker */
    public function show(Speaker $speaker): SpeakerResource
    {
        Gate::authorize('view', $speaker);

        return new SpeakerResource($speaker);
    }

    /** Create a speaker */
    public function store(StoreSpeakerRequest $request): SpeakerResource
    {
        // refresh(): load the DB defaults omitted from the request.
        return new SpeakerResource(Speaker::query()->create($request->validated())->refresh());
    }

    /** Update a speaker (partial) */
    public function update(UpdateSpeakerRequest $request, Speaker $speaker): SpeakerResource
    {
        $speaker->update($request->validated());

        return new SpeakerResource($speaker);
    }

    /** Delete a speaker */
    public function destroy(Speaker $speaker, MediaService $media): Response
    {
        Gate::authorize('delete', $speaker);

        $media->delete($speaker->image);
        $speaker->delete();

        return response()->noContent();
    }
}
