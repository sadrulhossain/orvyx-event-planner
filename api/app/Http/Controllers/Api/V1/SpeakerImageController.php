<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreSpeakerImageRequest;
use App\Http\Resources\Api\V1\SpeakerResource;
use App\Models\Speaker;
use App\Services\MediaService;
use Illuminate\Support\Facades\Gate;

class SpeakerImageController extends Controller
{
    /**
     * Upload a speaker photo
     *
     * Multipart field `image` (jpeg, png or webp). Replaces the current image;
     * WebP variants are generated in the background.
     */
    public function store(StoreSpeakerImageRequest $request, Speaker $speaker, MediaService $media): SpeakerResource
    {
        $previous = $speaker->image;

        $speaker->update(['image' => $media->store($request->file('image'), 'speakers')]);
        $media->delete($previous);

        return new SpeakerResource($speaker);
    }

    /** Remove the speaker photo */
    public function destroy(Speaker $speaker, MediaService $media): SpeakerResource
    {
        Gate::authorize('update', $speaker);

        $media->delete($speaker->image);
        $speaker->update(['image' => null]);

        return new SpeakerResource($speaker);
    }
}
