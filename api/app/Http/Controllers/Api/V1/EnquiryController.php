<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreEnquiryRequest;
use App\Http\Requests\Api\V1\UpdateEnquiryRequest;
use App\Http\Resources\Api\V1\EnquiryResource;
use App\Models\Enquiry;
use App\Models\Setting;
use App\Notifications\NewEnquiry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;

class EnquiryController extends Controller
{
    /**
     * Send an enquiry for a custom event (public)
     *
     * Throttled per visitor; the honeypot field `website` must stay empty. The owner is emailed.
     * Answers `{"data":{"received":true}}`.
     */
    public function store(StoreEnquiryRequest $request): JsonResponse
    {
        $enquiry = Enquiry::query()->create($request->safe()->except('website'));

        $to = Setting::current()->email ?: config('contact.notify_to');

        if ($to) {
            Notification::route('mail', $to)->notify(new NewEnquiry($enquiry));
        }

        return response()->json(['data' => ['received' => true]], 201);
    }

    /**
     * List enquiries
     *
     * Newest first, 50 per page. Optional filter: `status` (new, contacted, closed).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Enquiry::class);

        $query = Enquiry::query()->with('type');

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        return EnquiryResource::collection($query->orderByDesc('id')->paginate(50));
    }

    /** Show an enquiry */
    public function show(Enquiry $enquiry): EnquiryResource
    {
        Gate::authorize('view', $enquiry);

        return new EnquiryResource($enquiry->load('type'));
    }

    /** Update an enquiry's status (new, contacted, closed) */
    public function update(UpdateEnquiryRequest $request, Enquiry $enquiry): EnquiryResource
    {
        $enquiry->update($request->validated());

        return new EnquiryResource($enquiry->load('type'));
    }

    /** Delete an enquiry */
    public function destroy(Enquiry $enquiry): Response
    {
        Gate::authorize('delete', $enquiry);

        $enquiry->delete();

        return response()->noContent();
    }
}
