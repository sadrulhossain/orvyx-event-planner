<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateRegistrationRequest;
use App\Http\Resources\Api\V1\RegistrationResource;
use App\Models\Registration;
use App\Services\RegistrationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RegistrationController extends Controller
{
    /**
     * List registrations
     *
     * Newest first, 50 per page. Filters: `event_id`, `ticket_type_id`, `status`, `checked_in` (1 or 0), and `q` (name, phone, email or reference code).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Registration::class);

        return RegistrationResource::collection($this->filtered($request)->with(['event', 'ticketType'])->orderByDesc('id')->paginate(50));
    }

    /**
     * Export registrations (CSV)
     *
     * Every registration matching the same filters as the list, as a UTF-8 CSV download (reference, event, ticket, name,
     * phone, email, quantity, status, check-in time, registered at). Cells that start with a formula character are quoted as text.
     */
    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request)->with(['event', 'ticketType'])->orderBy('id');
        $safe = fn (mixed $value): string => preg_match('/^[=+-@	]/', (string) $value) ? "'".$value : (string) $value;

        return response()->streamDownload(function () use ($query, $safe): void {
            $out = fopen('php://output', 'w');
            fwrite($out, 'ï»¿');
            fputcsv($out, ['Reference', 'Event', 'Ticket', 'Name', 'Phone', 'Email', 'Quantity', 'Status', 'Checked in', 'Registered']);

            $query->chunkById(500, function ($rows) use ($out, $safe): void {
                foreach ($rows as $r) {
                    fputcsv($out, array_map($safe, [
                        $r->reference_code, $r->event->title, $r->ticketType->name, $r->name, $r->phone, $r->email,
                        $r->quantity, $r->status, $r->checked_in_at?->toDateTimeString(), $r->created_at?->toDateTimeString(),
                    ]));
                }
            });

            fclose($out);
        }, 'registrations.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return Builder<Registration> */
    private function filtered(Request $request): Builder
    {
        $query = Registration::query();

        foreach (['event_id', 'ticket_type_id', 'status'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->query($filter));
            }
        }

        if ($request->filled('checked_in')) {
            $request->boolean('checked_in') ? $query->whereNotNull('checked_in_at') : $query->whereNull('checked_in_at');
        }

        if ($request->filled('q')) {
            $term = '%'.addcslashes((string) $request->query('q'), '%_\\').'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('phone', 'like', $term)
                ->orWhere('email', 'like', $term)->orWhere('reference_code', 'like', $term));
        }

        return $query;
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

        if ($request->boolean('checked_in') && in_array($registration->status, [Registration::CANCELLED, Registration::WAITING], true)) {
            throw ValidationException::withMessages(['checked_in' => 'Only a pending or confirmed registration can be checked in.']);
        }

        $fill = array_intersect_key($data, array_flip(['name', 'phone', 'email']));

        if (array_key_exists('checked_in', $data)) {
            $fill['checked_in_at'] = $data['checked_in'] ? ($registration->checked_in_at ?? now()) : null;
        }

        $registration->update($fill);

        return new RegistrationResource($registration->load(['event', 'ticketType']));
    }
}
