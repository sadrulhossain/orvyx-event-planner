<?php

use App\Models\Registration;
use App\Notifications\EventReminder;
use App\Notifications\WaitlistPromoted;
use App\Services\QrCode;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->event = makeEvent(['slug' => 'summit', 'capacity' => 3], ['quantity' => 3]);
    $this->url = '/api/v1/public/events/summit/registrations';
});

function bookReg($test, array $overrides = []): Registration
{
    $code = $test->postJson($test->url, registrationPayload($test->event, $overrides))->assertCreated()->json('data.reference_code');

    return Registration::query()->where('reference_code', $code)->firstOrFail();
}

it('encodes the QR code with correct Reed-Solomon words and format bits', function () {
    $qr = new QrCode;
    $rs = new ReflectionMethod($qr, 'reedSolomon');
    // Known version 1-M vector for "HELLO WORLD" (ISO 18004 worked example).
    $data = [32, 91, 11, 120, 209, 114, 220, 77, 67, 64, 236, 17, 236, 17, 236, 17];
    expect($rs->invoke($qr, $data))->toBe([196, 35, 39, 119, 235, 215, 231, 226, 93, 23]);

    $m = $qr->matrix('EV-7KQ3M9XP');
    // Format bits (bit 14 first) for level M, mask 0 are 101010000010010; the first copy sits around the top-left finder.
    $bits = [$m[0][8], $m[1][8], $m[2][8], $m[3][8], $m[4][8], $m[5][8], $m[7][8], $m[8][8], $m[8][7], $m[8][5], $m[8][4], $m[8][3], $m[8][2], $m[8][1], $m[8][0]];
    $second = array_map(fn (int $i) => $i < 8 ? $m[8][20 - $i] : $m[6 + $i][8], range(14, 0));
    $str = fn (array $b) => implode('', array_map(fn (bool $x) => $x ? '1' : '0', array_reverse($b)));
    expect($str($bits))->toBe('101010000010010')->and(implode('', array_map(fn (bool $x) => $x ? '1' : '0', $second)))->toBe('101010000010010')
        ->and($m[0][0])->toBeTrue()->and($m[13][8])->toBeTrue()->and($m[20][20])->toBeIn([true, false]);
    expect(fn () => $qr->svg(str_repeat('A', 15)))->toThrow(InvalidArgumentException::class);
});

it('serves the ticket QR as SVG for active registrations only', function () {
    $r = bookReg($this);

    $this->get("/api/v1/public/registrations/{$r->reference_code}/ticket.svg")
        ->assertOk()
        ->assertHeader('Content-Type', 'image/svg+xml')
        ->assertSee('<svg', false);

    $r->update(['status' => Registration::CANCELLED]);
    $this->get("/api/v1/public/registrations/{$r->reference_code}/ticket.svg")->assertNotFound();
    $this->get('/api/v1/public/registrations/EV-AAAAAAAA/ticket.svg')->assertNotFound();
});

it('serves an ICS file with the event', function () {
    $r = bookReg($this);

    $response = $this->get("/api/v1/public/registrations/{$r->reference_code}/event.ics")->assertOk();
    $body = $response->getContent();

    expect($response->headers->get('Content-Type'))->toContain('text/calendar')
        ->and($body)->toContain("BEGIN:VCALENDAR\r\n")->toContain('SUMMARY:Tech Meetup')->toContain("UID:{$r->reference_code}@")->toContain("END:VCALENDAR\r\n");

    $r->update(['status' => Registration::WAITING]);
    $this->get("/api/v1/public/registrations/{$r->reference_code}/event.ics")->assertNotFound();
});

it('keeps a booking that does not fit on the waiting list only when asked', function () {
    bookReg($this, ['quantity' => 3]);

    $this->postJson($this->url, registrationPayload($this->event))->assertUnprocessable()->assertJsonValidationErrorFor('quantity', 'error.details');

    $waiting = bookReg($this, ['join_waitlist' => true]);
    expect($waiting->status)->toBe(Registration::WAITING);
    $this->event->refresh();
    expect($this->event->seatsLeft())->toBe(0);
});

it('promotes the waiting list in order when a registration is cancelled', function () {
    Notification::fake();
    $first = bookReg($this, ['quantity' => 2]);
    bookReg($this, ['quantity' => 1]);
    $big = bookReg($this, ['quantity' => 2, 'join_waitlist' => true, 'email' => 'big@example.test']);
    $small = bookReg($this, ['quantity' => 1, 'join_waitlist' => true, 'email' => 'small@example.test']);

    actingAsRole('staff', ['registrations.update']);
    $this->patchJson("/api/v1/registrations/{$first->id}", ['status' => 'cancelled'])->assertOk();

    // 2 seats freed: the first in line (needs 2) is promoted, the later one stays waiting.
    expect($big->fresh()->status)->toBe(Registration::CONFIRMED)->and($small->fresh()->status)->toBe(Registration::WAITING);
    Notification::assertSentOnDemand(WaitlistPromoted::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'big@example.test');
});

it('promotes when capacity grows and refuses checking in a waiting registration', function () {
    bookReg($this, ['quantity' => 3]);
    $waiting = bookReg($this, ['join_waitlist' => true]);

    actingAsRole('staff', ['registrations.update', 'events.update']);
    $this->patchJson("/api/v1/registrations/{$waiting->id}", ['checked_in' => true])->assertUnprocessable()->assertJsonValidationErrorFor('checked_in', 'error.details');

    ticketOf($this->event)->update(['quantity' => 4]);
    expect($waiting->fresh()->status)->toBe(Registration::WAITING);
    $this->event->update(['capacity' => 4]);
    expect($waiting->fresh()->status)->toBe(Registration::CONFIRMED);
});

it('sends one reminder per confirmed registration inside the window', function () {
    Notification::fake();
    $soon = makeEvent(['slug' => 'soon', 'starts_at' => now()->addHours(5), 'ends_at' => now()->addHours(9)]);
    $far = makeEvent(['slug' => 'far']);
    $mk = fn ($event, $status) => Registration::query()->create([
        'event_id' => $event->id, 'ticket_type_id' => ticketOf($event)->id, 'reference_code' => Registration::newReferenceCode(),
        'name' => 'A', 'phone' => '+8801700000000', 'email' => 'a@example.test', 'quantity' => 1, 'status' => $status,
    ]);
    $due = $mk($soon, Registration::CONFIRMED);
    $mk($soon, Registration::PENDING);
    $mk($soon, Registration::WAITING);
    $mk($far, Registration::CONFIRMED);

    $this->artisan('events:send-reminders')->assertSuccessful();
    $this->artisan('events:send-reminders')->assertSuccessful();

    Notification::assertSentOnDemandTimes(EventReminder::class, 1);
    expect($due->fresh()->reminded_at)->not->toBeNull();
});

it('adds an events summary to the dashboard', function () {
    bookReg($this, ['quantity' => 2]);
    bookReg($this, ['quantity' => 2, 'join_waitlist' => true]);

    actingAsRole('viewer', ['dashboard.view', 'events.view', 'registrations.view']);
    $this->getJson('/api/v1/dashboard')->assertOk()
        ->assertJsonPath('data.events_summary.upcoming_events', 1)
        ->assertJsonPath('data.events_summary.seats_booked', 2)
        ->assertJsonPath('data.events_summary.seats_capacity', 3)
        ->assertJsonPath('data.events_summary.waiting', 1)
        ->assertJsonPath('data.events_summary.next_event.seats_left', 1);
});
