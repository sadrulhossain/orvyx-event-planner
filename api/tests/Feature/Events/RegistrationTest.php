<?php

use App\Models\Event;
use App\Models\Registration;

beforeEach(function () {
    $this->event = makeEvent(['slug' => 'summit', 'capacity' => 5], ['quantity' => 3]);
    $this->url = '/api/v1/public/events/summit/registrations';
});

it('confirms free tickets at once and returns a reference code', function () {
    $response = $this->postJson($this->url, registrationPayload($this->event, ['quantity' => 2]))
        ->assertCreated()
        ->assertJsonPath('data.status', 'confirmed')
        ->assertJsonPath('data.quantity', 2)
        ->assertJsonPath('data.event.slug', 'summit');

    expect($response->json('data.reference_code'))->toMatch('/^EV-[A-Z2-9]{8}$/')
        ->and($response->json('data'))->not->toHaveKeys(['email', 'phone']);
    expect(Registration::count())->toBe(1);
});

it('keeps paid tickets pending until the organiser confirms', function () {
    $event = makeEvent(['slug' => 'paid'], ['price' => 1500]);

    $this->postJson('/api/v1/public/events/paid/registrations', registrationPayload($event))
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending');
});

it('refuses more tickets than the ticket type holds, counting pending and confirmed', function () {
    $this->postJson($this->url, registrationPayload($this->event, ['quantity' => 2]))->assertCreated();

    $this->postJson($this->url, registrationPayload($this->event, ['quantity' => 2]))
        ->assertUnprocessable()
        ->assertJsonPath('error.details.quantity.0', 'Not enough tickets left.');

    $this->postJson($this->url, registrationPayload($this->event, ['quantity' => 1]))->assertCreated();
    expect(Registration::count())->toBe(2);
});

it('also respects the event capacity across ticket types', function () {
    $this->event->ticketTypes()->create(['name' => 'VIP', 'price' => 0, 'quantity' => 10]);
    $vip = $this->event->ticketTypes()->where('name', 'VIP')->first();

    $this->postJson($this->url, registrationPayload($this->event, ['ticket_type_id' => $vip->id, 'quantity' => 5]))->assertCreated();
    $this->postJson($this->url, registrationPayload($this->event, ['quantity' => 1]))->assertUnprocessable()->assertJsonValidationErrorFor('quantity', 'error.details');
});

it('frees seats when a registration is cancelled', function () {
    $this->postJson($this->url, registrationPayload($this->event, ['quantity' => 3]))->assertCreated();
    Registration::query()->update(['status' => Registration::CANCELLED]);

    $this->postJson($this->url, registrationPayload($this->event, ['quantity' => 3]))->assertCreated();
});

it('refuses closed, draft, finished events and tickets outside their sales window', function () {
    $this->event->update(['status' => Event::CLOSED]);
    $this->postJson($this->url, registrationPayload($this->event))->assertUnprocessable()->assertJsonPath('error.details.event.0', 'Registration is closed for this event.');

    $this->event->update(['status' => Event::DRAFT]);
    $this->postJson($this->url, registrationPayload($this->event))->assertNotFound();

    $this->event->update(['status' => Event::PUBLISHED, 'starts_at' => now()->subDays(2), 'ends_at' => now()->subDay()]);
    $this->postJson($this->url, registrationPayload($this->event))->assertUnprocessable();

    $this->event->update(['starts_at' => now()->addDay(), 'ends_at' => now()->addDays(2)]);
    ticketOf($this->event)->update(['sales_start_at' => now()->addHour()]);
    $this->postJson($this->url, registrationPayload($this->event))->assertUnprocessable()->assertJsonValidationErrorFor('ticket_type_id', 'error.details');

    ticketOf($this->event)->update(['sales_start_at' => null, 'sales_end_at' => now()->subHour()]);
    $this->postJson($this->url, registrationPayload($this->event))->assertUnprocessable();
});

it('rejects a ticket type of another event', function () {
    $other = makeEvent(['slug' => 'other']);

    $this->postJson($this->url, registrationPayload($this->event, ['ticket_type_id' => ticketOf($other)->id]))
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('ticket_type_id', 'error.details');
});

it('validates the form and ignores bots', function () {
    $response = $this->postJson($this->url, ['quantity' => 0, 'email' => 'nope', 'phone' => 'abc'])->assertUnprocessable();

    expect(array_keys($response->json('error.details')))->toEqualCanonicalizing(['ticket_type_id', 'name', 'phone', 'email', 'quantity']);

    $this->postJson($this->url, registrationPayload($this->event, ['website' => 'http://spam.test']))->assertUnprocessable()->assertJsonValidationErrorFor('website', 'error.details');
    $this->postJson($this->url, registrationPayload($this->event, ['quantity' => 11]))->assertUnprocessable();
    expect(Registration::count())->toBe(0);
});

it('throttles registrations per visitor', function () {
    config(['events.per_minute' => 2]);

    $this->postJson($this->url, registrationPayload($this->event))->assertCreated();
    $this->postJson($this->url, registrationPayload($this->event))->assertCreated();
    $this->postJson($this->url, registrationPayload($this->event))->assertStatus(429);
});
