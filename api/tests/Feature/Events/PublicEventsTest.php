<?php

use App\Models\Event;
use App\Models\Registration;
use Database\Seeders\EventsModuleSeeder;

beforeEach(function () {
    $this->seed(EventsModuleSeeder::class);
});

it('lists published and closed events but never drafts, soonest first', function () {
    makeEvent(['title' => 'Later', 'starts_at' => now()->addDays(20), 'ends_at' => now()->addDays(20)->addHours(2)]);
    makeEvent(['title' => 'Sooner']);
    makeEvent(['title' => 'Closed one', 'status' => Event::CLOSED, 'starts_at' => now()->addDays(30), 'ends_at' => now()->addDays(30)->addHours(2)]);
    makeEvent(['title' => 'Hidden draft', 'status' => Event::DRAFT]);

    $response = $this->getJson('/api/v1/public/events')->assertOk();

    expect(collect($response->json('data'))->pluck('title')->all())->toBe(['Sooner', 'Later', 'Closed one']);
    $response->assertJsonPath('data.0.registration_open', true)->assertJsonPath('data.2.registration_open', false);
    expect($response->json('data.0'))->not->toHaveKeys(['description', 'sessions', 'ticket_types', 'capacity']);
});

it('splits upcoming and past events and filters by type', function () {
    makeEvent(['title' => 'Past', 'starts_at' => now()->subDays(5), 'ends_at' => now()->subDays(5)->addHours(2)]);
    makeEvent(['title' => 'Future']);

    $this->getJson('/api/v1/public/events?when=past')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Past');
    $this->getJson('/api/v1/public/events?type=conference')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/public/events?type=wedding')->assertOk()->assertJsonCount(0, 'data');
});

it('shows one event with sessions, speakers and ticket types, and hides drafts', function () {
    $event = makeEvent(['slug' => 'dhaka-tech', 'description' => '<p>Hello</p><script>alert(1)</script>'], ['price' => 500, 'quantity' => 4]);
    $speaker = $event->speakers()->create(['name' => 'Nusrat Jahan', 'role' => 'CTO']);
    $event->sessions()->create(['title' => 'Keynote', 'speaker_id' => $speaker->id, 'starts_at' => $event->starts_at, 'ends_at' => $event->starts_at->copy()->addHour(), 'room' => 'Hall A']);
    Registration::create(['event_id' => $event->id, 'ticket_type_id' => ticketOf($event)->id, 'reference_code' => 'EV-AAAAAAAA', 'name' => 'A', 'phone' => '01700000000', 'email' => 'a@example.test', 'quantity' => 3, 'status' => 'confirmed']);

    $this->getJson('/api/v1/public/events/dhaka-tech')
        ->assertOk()
        ->assertJsonPath('data.slug', 'dhaka-tech')
        ->assertJsonPath('data.description', '<p>Hello</p>')
        ->assertJsonPath('data.sessions.0.title', 'Keynote')
        ->assertJsonPath('data.speakers.0.name', 'Nusrat Jahan')
        ->assertJsonPath('data.ticket_types.0.price', '500.00')
        ->assertJsonPath('data.ticket_types.0.seats_left', 1)
        ->assertJsonPath('data.seats_left', 7);

    makeEvent(['slug' => 'secret', 'status' => Event::DRAFT]);
    $this->getJson('/api/v1/public/events/secret')->assertNotFound();
    $this->getJson('/api/v1/public/events/nope')->assertNotFound();
});

it('cancelled registrations free their seats in the public numbers', function () {
    $event = makeEvent(['slug' => 'seats']);
    Registration::create(['event_id' => $event->id, 'ticket_type_id' => ticketOf($event)->id, 'reference_code' => 'EV-BBBBBBBB', 'name' => 'A', 'phone' => '01700000000', 'email' => 'a@example.test', 'quantity' => 4, 'status' => 'cancelled']);

    $this->getJson('/api/v1/public/events/seats')->assertJsonPath('data.seats_left', 10);
});

it('collapses both languages with ?lang and lists event types', function () {
    config(['locales.supported' => ['en', 'bn'], 'locales.default' => 'en', 'locales.second' => 'bn']);
    makeEvent(['slug' => 'bn-event', 'title' => 'Meetup', 'title_2nd' => 'মিটআপ']);

    $this->getJson('/api/v1/public/events/bn-event?lang=bn')->assertOk()->assertJsonPath('data.title', 'মিটআপ')->assertJsonMissingPath('data.title_2nd');
    $this->getJson('/api/v1/public/event-types')->assertOk()->assertJsonCount(4, 'data')->assertJsonPath('data.0.slug', 'wedding');
});
