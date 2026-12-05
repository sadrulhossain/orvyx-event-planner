<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Registration;
use App\Models\TicketType;
use App\Notifications\WaitlistPromoted;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/** Creates registrations without overselling: the event row is locked while seats are counted. */
class RegistrationService
{
    /**
     * With `join_waitlist` a booking that does not fit is kept as `waiting` (no seats held) instead of being refused.
     *
     * @param  array{ticket_type_id: int, name: string, phone: string, email: string, quantity: int, lang?: string|null, join_waitlist?: bool|null}  $data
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

            $waiting = $data['quantity'] > $ticket->seatsLeft();

            if ($waiting && empty($data['join_waitlist'])) {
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
                'locale' => $data['lang'] ?? null,
                // Free tickets are confirmed at once; paid ones wait for the organiser to confirm the payment.
                'status' => $waiting ? Registration::WAITING : ($ticket->isFree() ? Registration::CONFIRMED : Registration::PENDING),
            ]);
        });
    }

    /**
     * Change a registration's status. Bringing a cancelled or waiting one into the event needs free seats; freed seats go to the waiting list.
     *
     * @throws ValidationException
     */
    public function changeStatus(Registration $registration, string $status): Registration
    {
        $current = DB::transaction(function () use ($registration, $status): Registration {
            $event = Event::query()->whereKey($registration->event_id)->lockForUpdate()->firstOrFail();
            $current = Registration::query()->findOrFail($registration->id);

            if (in_array($current->status, [Registration::CANCELLED, Registration::WAITING], true) && in_array($status, Registration::ACTIVE, true)) {
                $ticket = $current->ticketType()->firstOrFail()->setRelation('event', $event);

                if ($current->quantity > $ticket->seatsLeft()) {
                    throw ValidationException::withMessages(['status' => 'Not enough tickets left to restore this registration.']);
                }
            }

            $current->update(['status' => $status]);

            return $current;
        });

        if (! in_array($status, Registration::ACTIVE, true)) {
            $this->promoteWaiting($current->event_id);
        }

        return $current;
    }

    /**
     * Gives free seats to the waiting list, oldest first. A registration that still does not fit is skipped, so a smaller
     * one behind it may take the seats. Free tickets become `confirmed`, paid ones `pending`. Each person is emailed.
     *
     * @return Collection<int, Registration> the promoted registrations
     */
    public function promoteWaiting(int $eventId): Collection
    {
        $promoted = DB::transaction(function () use ($eventId): Collection {
            $event = Event::query()->whereKey($eventId)->lockForUpdate()->first();
            $promoted = new Collection;

            if ($event === null || $event->status !== Event::PUBLISHED || $event->ends_at->isPast()) {
                return $promoted;
            }

            $queue = Registration::query()->where('event_id', $eventId)->where('status', Registration::WAITING)->with('ticketType')->orderBy('id')->get();

            foreach ($queue as $registration) {
                $ticket = $registration->ticketType->setRelation('event', $event);

                if ($registration->quantity <= $ticket->seatsLeft()) {
                    $registration->update(['status' => $ticket->isFree() ? Registration::CONFIRMED : Registration::PENDING]);
                    $promoted->push($registration);
                }
            }

            return $promoted;
        });

        foreach ($promoted as $registration) {
            Notification::route('mail', $registration->email)->notify(new WaitlistPromoted($registration));
        }

        return $promoted;
    }
}
