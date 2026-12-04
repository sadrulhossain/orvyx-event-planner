<?php

use App\Models\Enquiry;
use App\Models\EventType;
use App\Models\GalleryItem;
use App\Models\Registration;
use App\Notifications\NewEnquiry;
use App\Notifications\RegistrationConfirmed;
use Database\Seeders\EventsModuleSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->seed(EventsModuleSeeder::class);
    config(['events.timezone' => 'Asia/Dhaka', 'locales.supported' => ['en', 'bn'], 'locales.default' => 'en', 'locales.second' => 'bn']);
});

it('lists the events that run in a month, in the event timezone', function () {
    // 00:30 on 1 March in Dhaka is still 28 February in UTC: it belongs to March.
    makeEvent(['title' => 'Early March', 'starts_at' => '2027-02-28 18:30:00', 'ends_at' => '2027-02-28 20:30:00']);
    makeEvent(['title' => 'Late February', 'starts_at' => '2027-02-27 10:00:00', 'ends_at' => '2027-02-27 12:00:00']);
    makeEvent(['title' => 'April', 'starts_at' => '2027-04-02 10:00:00', 'ends_at' => '2027-04-02 12:00:00']);

    $titles = fn (string $month) => collect($this->getJson("/api/v1/public/events?month={$month}")->assertOk()->json('data'))->pluck('title')->all();

    expect($titles('2027-03'))->toBe(['Early March'])
        ->and($titles('2027-02'))->toBe(['Late February'])
        ->and($titles('2027-04'))->toBe(['April']);

    $this->getJson('/api/v1/public/events?month=2027-13')->assertStatus(422);
    $this->getJson('/api/v1/public/events?month=next')->assertStatus(422);
});

it('lets the list be paged with per_page up to 50', function () {
    foreach (range(1, 3) as $i) {
        makeEvent(['title' => "E{$i}"]);
    }

    $this->getJson('/api/v1/public/events?per_page=2')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.last_page', 2);
    $this->getJson('/api/v1/public/events?per_page=500')->assertOk()->assertJsonPath('meta.per_page', 50);
});

it('looks a registration up by reference code without exposing contact details', function () {
    $event = makeEvent(['slug' => 'lookup']);
    $code = $this->postJson('/api/v1/public/events/lookup/registrations', registrationPayload($event))->assertCreated()->json('data.reference_code');

    $response = $this->getJson("/api/v1/public/registrations/{$code}")->assertOk()
        ->assertJsonPath('data.name', 'Rahim Uddin')
        ->assertJsonPath('data.event.slug', 'lookup')
        ->assertJsonPath('data.status', 'confirmed');
    expect($response->json('data'))->not->toHaveKeys(['email', 'phone']);

    $this->getJson('/api/v1/public/registrations/EV-ZZZZZZZZ')->assertNotFound();
    $this->getJson('/api/v1/public/registrations/not-a-code')->assertNotFound();
});

it('emails the registrant a confirmation in their language', function () {
    Notification::fake();
    $event = makeEvent(['slug' => 'mail', 'title' => 'Meetup', 'title_2nd' => 'মিটআপ'], ['price' => 500]);

    $this->postJson('/api/v1/public/events/mail/registrations', registrationPayload($event, ['lang' => 'bn']))->assertCreated();

    Notification::assertSentOnDemand(RegistrationConfirmed::class, function (RegistrationConfirmed $n, array $channels, $notifiable) {
        $mail = $n->toMail($notifiable);
        $text = $mail->subject.' '.implode(' ', $mail->introLines);

        return $notifiable->routes['mail'] === 'rahim@example.test'
            && str_contains($mail->subject, 'মিটআপ')
            && str_contains($text, 'পেমেন্ট')
            && str_contains($text, Registration::first()->reference_code);
    });
});

it('writes the confirmation in English by default and says free tickets are confirmed', function () {
    Notification::fake();
    $event = makeEvent(['slug' => 'mail-en', 'title' => 'Meetup']);

    $this->postJson('/api/v1/public/events/mail-en/registrations', registrationPayload($event))->assertCreated();

    Notification::assertSentOnDemand(RegistrationConfirmed::class, function (RegistrationConfirmed $n, array $channels, $notifiable) {
        $mail = $n->toMail($notifiable);

        return $mail->subject === 'Your registration: Meetup' && in_array('Your registration is confirmed.', $mail->introLines, true);
    });

    $this->postJson('/api/v1/public/events/mail-en/registrations', registrationPayload($event, ['lang' => 'xx']))->assertUnprocessable()->assertJsonValidationErrorFor('lang', 'error.details');
});

it('accepts an enquiry for a custom event and emails the planner', function () {
    Notification::fake();
    $type = EventType::first();
    config(['contact.notify_to' => 'planner@example.test']);

    $this->postJson('/api/v1/enquiries', ['name' => 'Salma Akter', 'phone' => '01711111111', 'event_type_id' => $type->id, 'event_date' => now()->addMonth()->toDateString(), 'guests' => 150, 'budget' => 500000, 'message' => 'A wedding reception.'])
        ->assertCreated()->assertJsonPath('data.received', true);

    expect(Enquiry::count())->toBe(1)->and(Enquiry::first()->status)->toBe('new');
    Notification::assertSentOnDemand(NewEnquiry::class);
});

it('validates enquiries and ignores bots', function () {
    $response = $this->postJson('/api/v1/enquiries', ['phone' => 'x', 'event_date' => '2001-01-01', 'guests' => 0, 'event_type_id' => 9999])->assertUnprocessable();

    expect(array_keys($response->json('error.details')))->toEqualCanonicalizing(['name', 'phone', 'event_date', 'guests', 'event_type_id', 'message']);
    $this->postJson('/api/v1/enquiries', ['name' => 'A', 'phone' => '01711111111', 'message' => 'm', 'website' => 'http://spam.test'])->assertUnprocessable();
    expect(Enquiry::count())->toBe(0);
});

it('throttles enquiries per visitor', function () {
    config(['events.enquiries_per_minute' => 1]);
    $payload = ['name' => 'A', 'phone' => '01711111111', 'message' => 'm'];

    $this->postJson('/api/v1/enquiries', $payload)->assertCreated();
    $this->postJson('/api/v1/enquiries', $payload)->assertStatus(429);
});

it('lets the planner list enquiries, set their status and delete them', function () {
    $enquiry = Enquiry::create(['name' => 'A', 'phone' => '01711111111', 'message' => 'm']);
    Enquiry::create(['name' => 'B', 'phone' => '01722222222', 'message' => 'm', 'status' => 'closed']);

    $this->getJson('/api/v1/enquiries')->assertUnauthorized();
    actingAsRole('nobody');
    $this->getJson('/api/v1/enquiries')->assertForbidden();

    actingAsRole('planner', ['enquiries.view', 'enquiries.update', 'enquiries.delete']);
    $this->getJson('/api/v1/enquiries')->assertOk()->assertJsonCount(2, 'data');
    $this->getJson('/api/v1/enquiries?status=new')->assertOk()->assertJsonCount(1, 'data');
    $this->patchJson("/api/v1/enquiries/{$enquiry->id}", ['status' => 'contacted'])->assertOk()->assertJsonPath('data.status', 'contacted');
    $this->patchJson("/api/v1/enquiries/{$enquiry->id}", ['status' => 'bogus'])->assertUnprocessable();
    $this->deleteJson("/api/v1/enquiries/{$enquiry->id}")->assertNoContent();
});

it('shows the photos of an event on its page and filters the gallery by event', function () {
    $event = makeEvent(['slug' => 'photos']);
    GalleryItem::create(['event_id' => $event->id, 'title' => 'Stage']);
    GalleryItem::create(['event_id' => $event->id, 'title' => 'Hidden', 'is_visible' => false]);
    GalleryItem::create(['title' => 'General']);

    $this->getJson('/api/v1/public/events/photos')->assertOk()->assertJsonCount(1, 'data.gallery')->assertJsonPath('data.gallery.0.title', 'Stage');
    $this->getJson("/api/v1/public/gallery?event_id={$event->id}")->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/public/gallery')->assertOk()->assertJsonCount(2, 'data');
});
