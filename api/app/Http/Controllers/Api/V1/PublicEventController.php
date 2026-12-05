<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreRegistrationRequest;
use App\Http\Resources\Api\V1\EventTypeResource;
use App\Http\Resources\Api\V1\PublicEventResource;
use App\Http\Resources\Api\V1\PublicRegistrationResource;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Registration;
use App\Notifications\RegistrationConfirmed;
use App\Services\IcsCalendar;
use App\Services\QrCode;
use App\Services\RegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

class PublicEventController extends Controller
{
    /**
     * List event types (public)
     *
     * Ordered by `sort_order`. No authentication.
     */
    public function types(): AnonymousResourceCollection
    {
        return EventTypeResource::collection(EventType::query()->orderBy('sort_order')->orderBy('id')->get());
    }

    /**
     * List events (public)
     *
     * Published and closed events with remaining seats, 12 per page (`per_page` up to 50). Filters: `type` (event type slug),
     * `month` (YYYY-MM, events that run in that month, for calendars), `when` = `upcoming` (soonest first, the default) or `past`
     * (latest first). No authentication.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Event::query()->public()->with('type')->withSum(['registrations as seats_taken' => fn ($q) => $q->whereIn('status', Registration::ACTIVE)], 'quantity');

        if ($request->filled('type')) {
            $query->whereHas('type', fn ($q) => $q->where('slug', $request->query('type')));
        }

        if ($month = $request->query('month')) {
            abort_unless(is_string($month) && preg_match('/^[0-9]{4}-(0[1-9]|1[0-2])$/', $month), 422, 'month must be YYYY-MM.');

            // Month boundaries in the event timezone (the 1st, so adding a month cannot overflow), compared in UTC.
            $first = Carbon::createFromFormat('Y-m-d H:i:s', $month.'-01 00:00:00', config('events.timezone'));
            $query->where('starts_at', '<', $first->copy()->addMonth()->utc())->where('ends_at', '>=', $first->copy()->utc())->orderBy('starts_at');
        } elseif ($request->query('when') === 'past') {
            $query->where('ends_at', '<', now())->orderByDesc('starts_at');
        } else {
            $query->where('ends_at', '>=', now())->orderBy('starts_at');
        }

        return PublicEventResource::collection($query->paginate(min(50, max(1, (int) $request->query('per_page', 12)))));
    }

    /**
     * Show an event (public)
     *
     * One published or closed event by slug, with its sessions, speakers and ticket types. A draft answers 404.
     */
    public function show(string $slug): PublicEventResource
    {
        $event = Event::query()->public()->where('slug', $slug)
            ->withSum(['registrations as seats_taken' => fn ($q) => $q->whereIn('status', Registration::ACTIVE)], 'quantity')
            ->with([
                'type', 'sessions', 'speakers', 'gallery',
                'ticketTypes' => fn ($q) => $q->withSum(['registrations as seats_taken' => fn ($r) => $r->whereIn('status', Registration::ACTIVE)], 'quantity'),
            ])->firstOrFail();

        return new PublicEventResource($event, detail: true);
    }

    /**
     * Look up a registration by reference code (public)
     *
     * For the confirmation page: the registrant's name, status, tickets and event, never the phone or email. The code is the secret; lookups are throttled.
     */
    public function registration(string $code): PublicRegistrationResource
    {
        $registration = Registration::query()->where('reference_code', $code)->with(['event', 'ticketType'])->firstOrFail();

        return new PublicRegistrationResource($registration);
    }

    /**
     * Ticket QR code (public)
     *
     * An SVG image of the QR code that holds the reference code, for the door. Only `pending` and `confirmed` registrations have a ticket;
     * others answer 404. The code is the secret; lookups are throttled.
     */
    public function ticket(string $code, QrCode $qr): Response
    {
        $registration = Registration::query()->where('reference_code', $code)->whereIn('status', Registration::ACTIVE)->firstOrFail();

        return response($qr->svg($registration->reference_code), 200, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'private, no-store']);
    }

    /**
     * Calendar file (public)
     *
     * An iCalendar (.ics) file with the event, to add it to a calendar. Registrations that are cancelled or on the waiting list answer 404.
     */
    public function calendar(string $code, IcsCalendar $ics): Response
    {
        $registration = Registration::query()->where('reference_code', $code)->whereIn('status', Registration::ACTIVE)->with('event')->firstOrFail();

        return response($ics->forRegistration($registration), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$registration->reference_code.'.ics"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Register for an event (public)
     *
     * Books tickets of one ticket type. Free tickets are confirmed at once; paid tickets stay `pending`
     * until the organiser confirms the payment. Answers 422 with `quantity` when too few tickets are left, unless `join_waitlist` is true:
     * then the registration is kept as `waiting` (no seats held) and moves up when seats free up.
     * Keep the returned `reference_code`.
     */
    public function register(StoreRegistrationRequest $request, string $slug, RegistrationService $service): JsonResponse
    {
        $event = Event::query()->public()->where('slug', $slug)->firstOrFail();

        $registration = $service->register($event, $request->safe()->only(['ticket_type_id', 'name', 'phone', 'email', 'quantity', 'lang', 'join_waitlist']));

        Notification::route('mail', $registration->email)->notify(new RegistrationConfirmed($registration));

        return (new PublicRegistrationResource($registration->load(['event', 'ticketType'])))->response()->setStatusCode(201);
    }
}
