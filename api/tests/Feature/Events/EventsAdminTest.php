<?php

use App\Models\Event;
use App\Models\EventType;
use App\Models\Menu;
use App\Models\Registration;
use Database\Seeders\EventsModuleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Storage::fake('uploads');
    $this->seed(EventsModuleSeeder::class);
});

it('requires authentication and permissions on every admin list', function () {
    foreach (['event-types', 'events', 'speakers', 'sessions', 'ticket-types', 'registrations'] as $path) {
        $this->getJson("/api/v1/{$path}")->assertUnauthorized();
    }

    actingAsRole('nobody');

    foreach (['event-types', 'events', 'speakers', 'sessions', 'ticket-types', 'registrations'] as $path) {
        $this->getJson("/api/v1/{$path}")->assertForbidden();
    }
});

it('seeds permissions, menus, default types and role grants idempotently', function () {
    $this->seed(EventsModuleSeeder::class);

    expect(EventType::count())->toBe(4)
        ->and(Menu::where('permission_name', 'registrations.view')->count())->toBe(1)
        ->and(Role::findByName('admin', 'api')->hasAllPermissions(['events.create', 'ticket_types.delete', 'registrations.update']))->toBeTrue()
        ->and(Role::findByName('staff', 'api')->hasPermissionTo('registrations.update'))->toBeTrue()
        ->and(Role::findByName('staff', 'api')->hasPermissionTo('events.create'))->toBeFalse();
});

it('creates an event, sanitises the description and rejects bad input', function () {
    actingAsRole('editor', ['events.create']);
    $type = EventType::first();
    $payload = [
        'event_type_id' => $type->id, 'title' => 'Annual Dinner', 'title_2nd' => 'বার্ষিক ডিনার', 'slug' => 'annual-dinner',
        'description' => '<p>Join us</p><script>x()</script>', 'starts_at' => '2027-03-01 18:00:00', 'ends_at' => '2027-03-01 22:00:00',
        'venue_map_url' => 'https://maps.example.test/x', 'capacity' => 200,
    ];

    $this->postJson('/api/v1/events', $payload)
        ->assertCreated()
        ->assertJsonPath('data.status', 'draft')
        ->assertJsonPath('data.description', '<p>Join us</p>')
        ->assertJsonPath('data.title_2nd', 'বার্ষিক ডিনার')
        ->assertJsonPath('data.type.slug', $type->slug);

    $response = $this->postJson('/api/v1/events', ['slug' => 'Bad Slug', 'ends_at' => '2027-01-01', 'starts_at' => '2027-02-01', 'capacity' => 0, 'venue_map_url' => 'javascript:alert(1)'])->assertUnprocessable();
    expect(array_keys($response->json('error.details')))->toEqualCanonicalizing(['event_type_id', 'title', 'slug', 'ends_at', 'capacity', 'venue_map_url']);

    $this->postJson('/api/v1/events', $payload)->assertUnprocessable()->assertJsonValidationErrorFor('slug', 'error.details');
});

it('updates and deletes an event, but not one with registrations', function () {
    $event = makeEvent(['slug' => 'update-me']);
    actingAsRole('editor', ['events.update', 'events.delete', 'events.view']);

    $this->patchJson("/api/v1/events/{$event->id}", ['status' => 'closed', 'capacity' => 20])->assertOk()->assertJsonPath('data.status', 'closed');
    $this->patchJson("/api/v1/events/{$event->id}", ['ends_at' => '2000-01-01'])->assertUnprocessable()->assertJsonValidationErrorFor('ends_at', 'error.details');
    $this->patchJson("/api/v1/events/{$event->id}", ['status' => 'archived'])->assertUnprocessable();

    Registration::create(['event_id' => $event->id, 'ticket_type_id' => ticketOf($event)->id, 'reference_code' => 'EV-CCCCCCCC', 'name' => 'A', 'phone' => '01700000000', 'email' => 'a@example.test']);
    $this->deleteJson("/api/v1/events/{$event->id}")->assertUnprocessable()->assertJsonValidationErrorFor('event', 'error.details');

    Registration::query()->delete();
    $this->deleteJson("/api/v1/events/{$event->id}")->assertNoContent();
    expect(Event::count())->toBe(0);
});

it('uploads and removes an event cover and a speaker photo', function () {
    $event = makeEvent();
    $speaker = $event->speakers()->create(['name' => 'S']);
    actingAsRole('editor', ['events.update', 'speakers.update']);

    $this->post("/api/v1/events/{$event->id}/image", ['image' => UploadedFile::fake()->image('c.jpg', 800, 600)], ['Accept' => 'application/json'])->assertOk();
    expect($event->refresh()->image)->not->toBeNull();
    $this->deleteJson("/api/v1/events/{$event->id}/image")->assertOk()->assertJsonPath('data.image', null);

    $this->post("/api/v1/speakers/{$speaker->id}/image", ['image' => UploadedFile::fake()->image('p.png', 400, 400)], ['Accept' => 'application/json'])->assertOk();
    $this->post("/api/v1/speakers/{$speaker->id}/image", ['image' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])->assertUnprocessable();
});

it('manages speakers, sessions and ticket types of an event', function () {
    $event = makeEvent();
    actingAsRole('editor', ['speakers.create', 'sessions.create', 'ticket_types.create', 'ticket_types.update', 'ticket_types.delete', 'ticket_types.view']);

    $speaker = $this->postJson('/api/v1/speakers', ['event_id' => $event->id, 'name' => 'Karim', 'bio' => 'Bio'])->assertCreated()->json('data');
    $other = makeEvent();
    $foreign = $other->speakers()->create(['name' => 'Foreign']);

    $this->postJson('/api/v1/sessions', ['event_id' => $event->id, 'title' => 'Talk', 'starts_at' => '2027-03-01 10:00', 'ends_at' => '2027-03-01 11:00', 'speaker_id' => $speaker['id'], 'room' => 'A'])
        ->assertCreated()->assertJsonPath('data.speaker_id', $speaker['id']);
    $this->postJson('/api/v1/sessions', ['event_id' => $event->id, 'title' => 'Talk', 'starts_at' => '2027-03-01 10:00', 'ends_at' => '2027-03-01 11:00', 'speaker_id' => $foreign->id])
        ->assertUnprocessable()->assertJsonValidationErrorFor('speaker_id', 'error.details');

    $ticket = $this->postJson('/api/v1/ticket-types', ['event_id' => $event->id, 'name' => 'VIP', 'price' => 2500, 'quantity' => 20, 'sales_start_at' => '2027-01-01', 'sales_end_at' => '2027-02-01'])
        ->assertCreated()->assertJsonPath('data.price', '2500.00')->json('data');
    $this->postJson('/api/v1/ticket-types', ['event_id' => $event->id, 'name' => 'X', 'price' => -1, 'quantity' => 0])->assertUnprocessable();

    $this->getJson("/api/v1/ticket-types?event_id={$event->id}")->assertOk()->assertJsonCount(2, 'data');

    Registration::create(['event_id' => $event->id, 'ticket_type_id' => $ticket['id'], 'reference_code' => 'EV-DDDDDDDD', 'name' => 'A', 'phone' => '01700000000', 'email' => 'a@example.test']);
    $this->deleteJson("/api/v1/ticket-types/{$ticket['id']}")->assertUnprocessable();
});

it('lists, filters, confirms, cancels and checks in registrations', function () {
    $event = makeEvent(['slug' => 'door'], ['price' => 100]);
    $this->postJson('/api/v1/public/events/door/registrations', registrationPayload($event, ['name' => 'Karim Hossain', 'phone' => '01711111111']))->assertCreated();
    $this->postJson('/api/v1/public/events/door/registrations', registrationPayload($event, ['name' => 'Salma Akter', 'phone' => '01822222222']))->assertCreated();
    $registration = Registration::where('name', 'Karim Hossain')->first();
    actingAsRole('staff', ['registrations.view', 'registrations.update']);

    $this->getJson('/api/v1/registrations')->assertOk()->assertJsonCount(2, 'data');
    $this->getJson('/api/v1/registrations?q=01822')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Salma Akter');
    $this->getJson("/api/v1/registrations?q={$registration->reference_code}")->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/registrations?status=confirmed')->assertOk()->assertJsonCount(0, 'data');

    $this->patchJson("/api/v1/registrations/{$registration->id}", ['status' => 'confirmed'])->assertOk()->assertJsonPath('data.status', 'confirmed');
    $this->patchJson("/api/v1/registrations/{$registration->id}", ['checked_in' => true])->assertOk();
    expect($registration->refresh()->checked_in_at)->not->toBeNull();
    $this->getJson('/api/v1/registrations?checked_in=1')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 1);
    $this->getJson('/api/v1/registrations?checked_in=0')->assertOk()->assertJsonCount(1, 'data');
    $this->patchJson("/api/v1/registrations/{$registration->id}", ['checked_in' => false])->assertOk()->assertJsonPath('data.checked_in_at', null);
    $this->patchJson("/api/v1/registrations/{$registration->id}", ['status' => 'bogus'])->assertUnprocessable();
    $this->deleteJson("/api/v1/registrations/{$registration->id}")->assertStatus(405);
});

it('refuses to bring a cancelled registration back when the seats are gone', function () {
    $event = makeEvent(['slug' => 'tight', 'capacity' => 2], ['quantity' => 2]);
    $first = Registration::create(['event_id' => $event->id, 'ticket_type_id' => ticketOf($event)->id, 'reference_code' => 'EV-EEEEEEEE', 'name' => 'A', 'phone' => '01700000000', 'email' => 'a@example.test', 'quantity' => 2, 'status' => 'cancelled']);
    $this->postJson('/api/v1/public/events/tight/registrations', registrationPayload($event, ['quantity' => 2]))->assertCreated();
    actingAsRole('staff', ['registrations.update']);

    $this->patchJson("/api/v1/registrations/{$first->id}", ['status' => 'confirmed'])->assertUnprocessable()->assertJsonValidationErrorFor('status', 'error.details');
    expect($first->refresh()->status)->toBe('cancelled');
});

it('cannot delete an event type that has events', function () {
    $event = makeEvent();
    actingAsRole('editor', ['event_types.delete', 'event_types.create']);

    $this->deleteJson("/api/v1/event-types/{$event->event_type_id}")->assertUnprocessable();
    $this->postJson('/api/v1/event-types', ['name' => 'Gala', 'slug' => 'gala'])->assertCreated()->assertJsonPath('data.slug', 'gala');
    $this->postJson('/api/v1/event-types', ['name' => 'Gala', 'slug' => 'gala'])->assertUnprocessable();
});

it('exports registrations as CSV for users with the export permission, quoting formula cells', function () {
    $event = makeEvent(['slug' => 'csv', 'title' => 'CSV Event']);
    Registration::create(['event_id' => $event->id, 'ticket_type_id' => ticketOf($event)->id, 'reference_code' => 'EV-FFFFFFFF', 'name' => '=HYPERLINK("http://evil.test")', 'phone' => '01700000000', 'email' => 'a@example.test', 'quantity' => 2, 'status' => 'confirmed']);
    Registration::create(['event_id' => $event->id, 'ticket_type_id' => ticketOf($event)->id, 'reference_code' => 'EV-GGGGGGGG', 'name' => 'Cancelled Person', 'phone' => '01700000001', 'email' => 'b@example.test', 'status' => 'cancelled']);

    $this->getJson('/api/v1/registrations/export')->assertUnauthorized();
    actingAsRole('staff', ['registrations.view', 'registrations.update']);
    $this->get('/api/v1/registrations/export')->assertForbidden();

    actingAsRole('exporter', ['registrations.export']);
    $response = $this->get('/api/v1/registrations/export?status=confirmed')->assertOk();
    $csv = $response->streamedContent();

    expect($response->headers->get('content-type'))->toContain('text/csv')
        ->and($csv)->toContain('Reference,Event,Ticket,Name')
        ->and($csv)->toContain('EV-FFFFFFFF')
        ->and($csv)->toContain("'=HYPERLINK")
        ->and($csv)->not->toContain('EV-GGGGGGGG');
});

it('shows seats taken and left on admin events and ticket types', function () {
    $event = makeEvent(['slug' => 'seats-admin', 'capacity' => 10], ['quantity' => 6]);
    Registration::create(['event_id' => $event->id, 'ticket_type_id' => ticketOf($event)->id, 'reference_code' => 'EV-HHHHHHHH', 'name' => 'A', 'phone' => '01700000000', 'email' => 'a@example.test', 'quantity' => 4, 'status' => 'pending']);
    Registration::create(['event_id' => $event->id, 'ticket_type_id' => ticketOf($event)->id, 'reference_code' => 'EV-JJJJJJJJ', 'name' => 'B', 'phone' => '01700000001', 'email' => 'b@example.test', 'quantity' => 3, 'status' => 'cancelled']);
    actingAsRole('viewer', ['events.view', 'ticket_types.view']);

    $this->getJson('/api/v1/events')->assertOk()->assertJsonPath('data.0.seats_taken', 4)->assertJsonPath('data.0.seats_left', 6);
    $this->getJson("/api/v1/events/{$event->id}")->assertOk()->assertJsonPath('data.seats_taken', 4);
    $this->getJson("/api/v1/ticket-types?event_id={$event->id}")->assertOk()->assertJsonPath('data.0.seats_left', 2);
});
