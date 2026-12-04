<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateRegistrationRequest;
use App\Http\Resources\Api\V1\RegistrationResource;
use App\Models\Registration;
use App\Services\RegistrationService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class RegistrationController extends Controller
{
    /**
     * List registrations
     *
     * Newest first, 50 per page. Filters: `event_id`, `ticket_type_id`, `status`, and `q` (name, phone, email or reference code).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Registration::class);

        $query = Registration::query()->with(['event', 'ticketType']);

        foreach (['event_id', 'ticket_type_id', 'status'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->query($filter));
            }
        }

        if ($request->filled('q')) {
            $term = '%'.addcslashes((string) $request->query('q'), '%_\\').'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('phone', 'like', $term)
                ->orWhere('email', 'like', $term)->orWhere('reference_code', 'like', $term));
        }

        return RegistrationResource::collection($query->orderByDesc('id')->paginate(50));
    }

    /** Show a registration */
    public function show(Registration $registration): RegistrationResource
    {
        Gate::authorize('view', $registration);

        return new RegistrationResource($registration->load(['event', 'ticketType']));
    }

    /**
     * Update a registration
     *
     * Confirm or cancel (`status`), correct the contact details, or mark arrival with `checked_in`.
     * Cancelling frees the seats; bringing a cancelled registration back needs free seats.
     */
    public function update(UpdateRegistrationRequest $request, Registration $registration, RegistrationService $service): RegistrationResource
    {
        $data = $request->validated();

        if (isset($data['status'])) {
            $registration = $service->changeStatus($registration, $data['status']);
        }

        $fill = array_intersect_key($data, array_flip(['name', 'phone', 'email']));

        if (array_key_exists('checked_in', $data)) {
            $fill['checked_in_at'] = $data['checked_in'] ? ($registration->checked_in_at ?? now()) : null;
        }

        $registration->update($fill);

        return new RegistrationResource($registration->load(['event', 'ticketType']));
    }
}
