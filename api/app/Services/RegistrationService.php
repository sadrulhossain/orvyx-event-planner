<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Registration;
use App\Models\TicketType;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Creates registrations without overselling: the event row is locked while seats are counted. */
class RegistrationService
{
    /**
     * @param  array{ticket_type_id: int, name: string, phone: string, email: string, quantity: int, lang?: string|null}  $data
     *
     * @throws ValidationException when the event or ticket cannot be booked, or too few seats are left
     */
    public function register(Event $event, array $data): Registration
    {
        return DB::transaction(function () use ($event, $data): Registration {
            $locked = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== Event::PUBLISHED || $locked->ends_at->isPast()) {
                throw ValidationException::withMessages(['event' => 'Registration is closed for this event.']);
            }

            /** @var TicketType|null $ticket */
            $ticket = $locked->ticketTypes()->whereKey($data['ticket_type_id'])->first();

            if ($ticket === null) {
                throw ValidationException::withMessages(['ticket_type_id' => 'This ticket type does not belong to the event.']);
            }

            if (! $ticket->onSale()) {
                throw ValidationException::withMessages(['ticket_type_id' => 'This ticket is not on sale right now.']);
            }

            $ticket->setRelation('event', $locked);

            if ($data['quantity'] > $ticket->seatsLeft()) {
                throw ValidationException::withMessages(['quantity' => 'Not enough tickets left.']);
            }

            return Registration::query()->create([
                'event_id' => $locked->id,
                'ticket_type_id' => $ticket->id,
                'reference_code' => Registration::newReferenceCode(),
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'quantity' => $data['quantity'],
                // Free tickets are confirmed at once; paid ones wait for the organiser to confirm the payment.
                'locale' => $data['lang'] ?? null,
                'status' => $ticket->isFree() ? Registration::CONFIRMED : Registration::PENDING,
            ]);
        });
    }

    /**
     * Change a registration's status. Bringing a cancelled one back needs free seats again.
     *
     * @throws ValidationException
     */
    public function changeStatus(Registration $registration, string $status): Registration
    {
        return DB::transaction(function () use ($registration, $status): Registration {
            $event = Event::query()->whereKey($registration->event_id)->lockForUpdate()->firstOrFail();
            $current = Registration::query()->findOrFail($registration->id);

            if ($current->status === Registration::CANCELLED && in_array($status, Registration::ACTIVE, true)) {
                $ticket = $current->ticketType()->firstOrFail()->setRelation('event', $event);

                if ($current->quantity > $ticket->seatsLeft()) {
                    throw ValidationException::withMessages(['status' => 'Not enough tickets left to restore this registration.']);
                }
            }

            $current->update(['status' => $status]);

            return $current;
        });
    }
}
